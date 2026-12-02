<?php

namespace App\Services\Ai;

/**
 * Service Voice Tutor Basa Jawa ("Si Swara") — Interaksi dua arah ala GoPrep.gg Preppy AI.
 * Menghasilkan balasan ucapan dan ekspresi avatar.
 */
class VoiceTutorService
{
    /**
     * Setiap balasan yang diucapkan TTS wajib berakhir dengan pertanyaan ini.
     */
    private const CLOSING_QUESTION = 'Apa lagi yang mau kamu tanyakan?';

    public function __construct(
        private readonly ChatClient $chatClient,
    ) {}

    /**
     * Hasilkan respon tutor percakapan Basa Jawa.
     *
     * @param  string  $userText  Teks transkripsi ucapan siswa.
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{
     *     balasan_teks: string,
     *     expression: string
     * }
     */
    public function generateReply(string $userText, array $history = [], string $contextMode = 'free_talk'): array
    {
        $userText = trim($userText);
        if ($userText === '') {
            return $this->withClosingQuestion([
                'balasan_teks' => 'Saya tidak mendengar suara Anda. Coba bicara lagi ya!',
                'expression' => 'curious',
            ]);
        }

        // 1. Coba panggil LLM eksternal (Groq Llama atau OpenAI/Gemini proxy)
        $llmResult = $this->callLlm($userText, $history, $contextMode);
        if ($llmResult !== null) {
            return $this->withClosingQuestion($llmResult);
        }

        // 2. Fallback deterministik cerdas untuk Basa Jawa jika LLM tidak merespons
        return $this->withClosingQuestion($this->smartJavaneseFallback($userText));
    }

    /**
     * Tutup setiap balasan dengan pertanyaan pembuka giliran berikutnya, karena
     * balasan ini juga yang diucapkan TTS. Satu tempat untuk semua jalur.
     *
     * @param  array<string, mixed>  $reply
     * @return array<string, mixed>
     */
    private function withClosingQuestion(array $reply): array
    {
        $balasan = rtrim(trim((string) $reply['balasan_teks']));
        $sudah = str_ends_with(mb_strtolower(rtrim($balasan, '.?! ')), mb_strtolower(rtrim(self::CLOSING_QUESTION, '?')));

        $reply['balasan_teks'] = $sudah
            ? $balasan
            : $balasan.' '.self::CLOSING_QUESTION;

        return $reply;
    }

    /**
     * Memanggil LLM provider cepat (Groq / Gemini proxy).
     */
    private function callLlm(string $userText, array $history, string $contextMode): ?array
    {
        $systemPrompt = <<<'PROMPT'
Kamu adalah "Si Swara", tutor percakapan dan koreksi Bahasa Jawa di aplikasi SwaraJawa.
Tugasmu adalah membimbing siswa SMP/SMA belajar percakapan, kosakata, dan unggah-ungguh Bahasa Jawa (Ngoko, Krama Madya, Krama Alus).

Panduan Berbicara & Menjawab:
1. Sampaikan evaluasi, koreksi pelafalan, atau penjelasan cara berbicara dalam Bahasa Indonesia yang ramah, santun, dan singkat (maksimal 2 kalimat).
2. Jika siswa bertanya atau perlu contoh kalimat Bahasa Jawa, berikan kalimat yang benar sebagai contoh.
3. Jika ucapan siswa sudah benar, berikan apresiasi ("Pintar! Sudah benar.") dalam Bahasa Indonesia.
4. Jangan pernah meminta siswa menirukan kalimat. Setiap `balasan_teks` WAJIB diakhiri pertanyaan persis: "Apa lagi yang mau kamu tanyakan?"
5. Format respon WAJIB JSON valid:
{
  "balasan_teks": "teks koreksi atau penjelasan dalam Bahasa Indonesia ramah, diakhiri 'Apa lagi yang mau kamu tanyakan?'",
  "voice": "id-ID-ArdiNeural",
  "expression": "happy" | "neutral" | "thinking" | "speaking" | "curious"
}
PROMPT;
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // Ambil 4 riwayat obrolan terakhir
        $recentHistory = array_slice($history, -4);
        foreach ($recentHistory as $msg) {
            if (isset($msg['role'], $msg['content'])) {
                $messages[] = [
                    'role' => $msg['role'] === 'user' ? 'user' : 'assistant',
                    'content' => (string) $msg['content'],
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $userText];

        // Gateway LLM (OpenAI-compatible). `stream: false` wajib karena
        // gateway ini streaming by default dan SSE membuat JSON tidak utuh.
        $raw = $this->chatClient->complete($messages, [
            'temperature' => 0.3,
            'max_tokens' => 200,
            'response_format' => ['type' => 'json_object'],
        ]);

        if ($raw !== null) {
            $parsed = $this->parseReply($raw);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * Ubah balasan mentah LLM menjadi struktur tutor.
     *
     * @return array{balasan_teks: string, voice: string, expression: string}|null
     */
    private function parseReply(string $raw): ?array
    {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw)) ?? $raw;
        $parsed = json_decode($clean, true);

        if (is_array($parsed) && isset($parsed['balasan_teks'])) {
            return [
                'balasan_teks' => (string) $parsed['balasan_teks'],
                'voice' => ! empty($parsed['voice']) ? (string) $parsed['voice'] : 'id-ID-ArdiNeural',
                'expression' => in_array($parsed['expression'] ?? '', ['happy', 'neutral', 'thinking', 'speaking', 'curious']) ? $parsed['expression'] : 'happy',
            ];
        }

        return null;
    }

    /**
     * Fallback cerdas Basa Jawa dengan pola umum percakapan & unggah-ungguh.
     */
    private function smartJavaneseFallback(string $text): array
    {
        $lower = mb_strtolower($text);

        // Kasus: Terima kasih
        if (str_contains($lower, 'terima kasih') || str_contains($lower, 'makasih') || str_contains($lower, 'matur nuwun')) {
            return [
                'balasan_teks' => 'Untuk berterima kasih secara sopan kepada orang tua atau guru, sampaikan: "Matur sembah nuwun sanget".',
                'voice' => 'id-ID-ArdiNeural',
                'expression' => 'happy',
            ];
        }

        // Kasus: Maaf / Nyuwun sewu
        if (str_contains($lower, 'maaf') || str_contains($lower, 'permisi') || str_contains($lower, 'nyuwun sewu') || str_contains($lower, 'pangapunten')) {
            return [
                'balasan_teks' => 'Kalau mau permisi lewat atau minta maaf secara sopan, ucapkan: "Nyuwun pangapunten lahir batin".',
                'voice' => 'id-ID-ArdiNeural',
                'expression' => 'neutral',
            ];
        }

        // Kasus: Salam / Selamat pagi / Sapaan
        if (str_contains($lower, 'halo') || str_contains($lower, 'hai') || str_contains($lower, 'pagi') || str_contains($lower, 'sugeng')) {
            return [
                'balasan_teks' => 'Selamat pagi! Saya Si Swara, teman belajar Bahasa Jawa kamu. Sapaan sopan kepada orang yang lebih tua: "Sugeng enjang, Mas".',
                'voice' => 'id-ID-ArdiNeural',
                'expression' => 'happy',
            ];
        }

        // Kasus: Makan / Nedha / Dhahar
        if (str_contains($lower, 'makan') || str_contains($lower, 'mangan') || str_contains($lower, 'lapar') || str_contains($lower, 'dhahar')) {
            return [
                'balasan_teks' => 'Bahasa Jawa makan memiliki tingkatan: mangan untuk ngoko, nedha untuk krama madya, dan dhahar untuk orang tua. Contoh untuk orang tua: "Bapak sampun dhahar".',
                'voice' => 'id-ID-ArdiNeural',
                'expression' => 'curious',
            ];
        }

        // Kasus: jawaban pendek
        return [
            'balasan_teks' => 'Pintar! Pengucapan dan tata bahasamu sudah semakin tepat.',
            'voice' => 'id-ID-ArdiNeural',
            'expression' => 'happy',
        ];
    }
}
