<?php

namespace App\Services\Ai;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Speech-to-Text Bahasa Jawa — FR-7.
 *
 * Dua provider dengan karakter berbeda:
 * - ElevenLabs Scribe (`scribe_v2`) akurat untuk `jav`; bahasa Jawa krama
 *   ditranskripsi hampir persis. Latensi ~1-1,5 detik per kalimat pendek.
 * - Groq Whisper LPU (`whisper-large-v3`) jauh lebih cepat (~0,3 detik) tapi
 *   kosakata Jawanya buruk: "nyuwun" → "nyewon", "kula badhe" → "kulobade",
 *   "sugeng enjing" → "sugeng enjing" (acak per rekaman). Karena itu Groq
 *   hanya cadangan, bukan pilihan utama.
 *
 * Kode bahasa Jawa di ElevenLabs adalah `jav` (ISO 639-3), bukan `jv-ID`
 * (format BCP-47) — jangan tertukar. Groq justru menolak `jw` dan menerima `jv`.
 *
 * Mode mock dipakai saat kredensial kosong / semua API gagal. Untuk demo
 * & pengujian, klien boleh mengirim `mock_transcript` agar alur penilaian
 * tetap teruji (PRD §9 mitigasi).
 */
class SttService
{
    public function isConfigured(): bool
    {
        return filled(config('services.groq.api_key')) || filled(config('services.elevenlabs.api_key'));
    }

    /**
     * `mock_transcript` hanya untuk demo lokal & pengujian. Di produksi nilai
     * dari klien diabaikan agar siswa tidak bisa memalsukan hasil transkripsi.
     */
    private function resolveMockTranscript(?string $mockTranscript): ?string
    {
        return app()->environment('production') ? null : $mockTranscript;
    }

    /**
     * Transkripsi audio base64 (kompatibel dengan endpoint speech yang ada).
     *
     * @return array{mock: bool, language: string, transcript: ?string, text: ?string, confidence: ?float, error: ?string}
     */
    public function transcribe(string $audioBase64, ?string $language = null, ?string $mockTranscript = null): array
    {
        $language ??= config('services.elevenlabs.language', 'jav');
        $mockTranscript = $this->resolveMockTranscript($mockTranscript);

        if (! $this->isConfigured()) {
            return $this->mock($language, $mockTranscript);
        }

        $mime = 'audio/wav';
        if (preg_match('/^data:([^;]+);base64,/', $audioBase64, $matches) === 1) {
            $mime = strtolower($matches[1]);
        }

        $audioBase64 = preg_replace('/^data:[^;]+;base64,/', '', $audioBase64) ?? $audioBase64;
        $decoded = base64_decode($audioBase64, true);

        if ($decoded === false || $decoded === '') {
            return $this->mock($language, $mockTranscript, 'Audio base64 tidak valid.');
        }

        // Groq menolak berkas tanpa ekstensi yang dikenal, sedangkan tempnam()
        // menghasilkan nama tanpa ekstensi. Pertahankan ekstensi dari MIME.
        $tmpPath = tempnam(sys_get_temp_dir(), 'sinau_stt_');

        if ($tmpPath === false) {
            return $this->mock($language, $mockTranscript, 'Gagal membuat berkas sementara.');
        }

        $tmpPath .= '.'.$this->extensionForMime($mime);
        file_put_contents($tmpPath, $decoded);

        try {
            return $this->transcribeFile($tmpPath, $language, $mockTranscript);
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Ekstensi berkas audio dari MIME data URI.
     */
    private function extensionForMime(string $mime): string
    {
        return match (true) {
            str_contains($mime, 'mpeg'), str_contains($mime, 'mp3') => 'mp3',
            str_contains($mime, 'mp4'), str_contains($mime, 'm4a') => 'm4a',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'opus') => 'opus',
            str_contains($mime, 'webm') => 'webm',
            str_contains($mime, 'flac') => 'flac',
            str_contains($mime, 'mpga') => 'mpga',
            default => 'wav',
        };
    }

    /**
     * Transkripsi berkas audio (UploadedFile atau path lokal).
     *
     * Provider dicoba berurutan sesuai `services.stt.driver`; provider tanpa
     * kredensial dilewati. Driver yang gagal tidak menghentikan alur selama
     * provider lain tersedia.
     *
     * @return array{mock: bool, language: string, transcript: ?string, text: ?string, confidence: ?float, error: ?string}
     */
    public function transcribeFile(UploadedFile|string $audio, string $languageCode = 'jav', ?string $mockTranscript = null): array
    {
        $mockTranscript = $this->resolveMockTranscript($mockTranscript);

        if (! $this->isConfigured()) {
            return $this->mock($languageCode, $mockTranscript);
        }

        $lastError = null;

        foreach ($this->providerOrder() as $provider) {
            $result = match ($provider) {
                'elevenlabs' => $this->transcribeWithElevenLabs($audio, $languageCode, $mockTranscript),
                'groq' => $this->transcribeWithGroq($audio, $languageCode, $mockTranscript),
                default => null,
            };

            if ($result === null) {
                continue;
            }

            if (($result['mock'] ?? true) === false && ($result['error'] ?? null) === null) {
                unset($result['success']);

                return $result;
            }

            $lastError = $result['error'] ?? $lastError;
            Log::info("STT {$provider} gagal, mencoba provider berikutnya bila tersedia.", [
                'error' => $lastError,
            ]);
        }

        return $this->mock($languageCode, $mockTranscript, $lastError ?? 'STT provider tidak merespons.');
    }

    /**
     * Urutan provider: driver terkonfigurasi lebih dulu, sisanya cadangan.
     *
     * @return array<int, string>
     */
    private function providerOrder(): array
    {
        $driver = (string) config('services.stt.driver', 'elevenlabs');
        $has = [
            'elevenlabs' => filled(config('services.elevenlabs.api_key')),
            'groq' => filled(config('services.groq.api_key')),
        ];

        $preferred = array_key_exists($driver, $has) ? $driver : 'elevenlabs';
        $order = [$preferred, ...array_keys(array_diff_key($has, [$preferred => true]))];

        return array_values(array_filter($order, fn (string $p): bool => $has[$p]));
    }

    /**
     * Transkripsi via Groq Whisper LPU.
     *
     * @return array{success: bool, mock?: bool, language?: string, transcript?: string, text?: string, confidence?: ?float, error: ?string}
     */
    public function transcribeWithGroq(UploadedFile|string $audio, string $languageCode = 'jv', ?string $mockTranscript = null): array
    {
        $filePath = $audio instanceof UploadedFile ? $audio->getRealPath() : $audio;
        $fileName = $audio instanceof UploadedFile ? $audio->getClientOriginalName() : basename($audio);
        $groqLang = ($languageCode === 'jav' || $languageCode === 'jw') ? 'jv' : $languageCode;

        $payload = [
            'model' => config('services.groq.whisper_model', 'whisper-large-v3'),
            'language' => $groqLang,
            'temperature' => 0,
            'response_format' => 'verbose_json',
        ];

        // Whisper tidak punya model khusus Jawa: tanpa petunjuk kosakata, kata
        // krama ditebak sebagai kata Indonesia/Inggris. Prompt glosarium hanya
        // dikirim bila diisi lewat env, karena bisa memengaruhi rekaman yang
        // sebenarnya berbahasa Indonesia.
        $glossary = trim((string) config('services.groq.prompt', ''));
        if ($glossary !== '' && $groqLang === 'jv') {
            $payload['prompt'] = $glossary;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.config('services.groq.api_key'),
            ])->timeout(30)->attach(
                'file', fopen($filePath, 'r'), $fileName
            )->post(config('services.groq.transcription_url', 'https://api.groq.com/openai/v1/audio/transcriptions'), $payload);

            if ($response->failed()) {
                Log::warning('Groq Whisper STT gagal', ['status' => $response->status(), 'body' => $response->body()]);

                return [
                    'success' => false,
                    'error' => 'Groq Whisper gagal: '.$response->status(),
                ];
            }

            $data = $response->json();
            $text = trim((string) ($data['text'] ?? ''));

            return [
                'success' => true,
                'mock' => false,
                'language' => $languageCode,
                'transcript' => $text,
                'text' => $text,
                'confidence' => $this->confidenceFromSegments($data['segments'] ?? null),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Groq Whisper STT exception', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Keyakinan transkripsi dari `avg_logprob` Whisper.
     *
     * Groq tidak mengirim field `confidence`; nilai tetap seperti 0.95 adalah
     * karangan. `avg_logprob` adalah log-probabilitas rata-rata per token,
     * dipetakan ke 0..1 lewat exp() lalu dirata-rata berbobot durasi segmen.
     */
    private function confidenceFromSegments(mixed $segments): ?float
    {
        if (! is_array($segments) || $segments === []) {
            return null;
        }

        $weighted = 0.0;
        $totalWeight = 0.0;

        foreach ($segments as $segment) {
            if (! is_array($segment) || ! isset($segment['avg_logprob'])) {
                return null;
            }

            $weight = max(0.0, (float) ($segment['duration'] ?? 0.0));
            $weight = $weight > 0.0 ? $weight : 1.0;

            $weighted += exp((float) $segment['avg_logprob']) * $weight;
            $totalWeight += $weight;
        }

        return $totalWeight > 0.0 ? round($weighted / $totalWeight, 4) : null;
    }

    /**
     * Transkripsi via ElevenLabs Scribe.
     */
    public function transcribeWithElevenLabs(UploadedFile|string $audio, string $languageCode = 'jav', ?string $mockTranscript = null): array
    {
        $mockTranscript = $this->resolveMockTranscript($mockTranscript);
        $filePath = $audio instanceof UploadedFile ? $audio->getRealPath() : $audio;
        $fileName = $audio instanceof UploadedFile ? $audio->getClientOriginalName() : basename($audio);
        $elLang = $languageCode === 'jw' ? 'jav' : $languageCode;

        try {
            $response = Http::withHeaders([
                'xi-api-key' => config('services.elevenlabs.api_key'),
            ])->timeout(60)->attach(
                'file', fopen($filePath, 'r'), $fileName
            )->post('https://api.elevenlabs.io/v1/speech-to-text', [
                'model_id' => config('services.elevenlabs.stt_model', 'scribe_v2'),
                'language_code' => $elLang,
            ]);

            if ($response->failed()) {
                Log::warning('ElevenLabs STT gagal', ['status' => $response->status()]);

                return $this->mock($languageCode, $mockTranscript, 'ElevenLabs STT gagal: '.$response->status());
            }

            $data = $response->json();
            $text = (string) ($data['text'] ?? '');

            return [
                'mock' => false,
                'language' => $data['language_code'] ?? $languageCode,
                'transcript' => $text,
                'text' => $text,
                'confidence' => isset($data['language_probability']) ? (float) $data['language_probability'] : null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('ElevenLabs STT exception', ['message' => $e->getMessage()]);

            return $this->mock($languageCode, $mockTranscript, $e->getMessage());
        }
    }

    /**
     * @return array{mock: bool, language: string, transcript: ?string, text: ?string, confidence: ?float, error: ?string}
     */
    private function mock(string $language, ?string $mockTranscript, ?string $error = null): array
    {
        return [
            'mock' => true,
            'language' => $language,
            'transcript' => $mockTranscript,
            'text' => $mockTranscript,
            'confidence' => $mockTranscript !== null ? 1.0 : null,
            'error' => $error,
        ];
    }
}
