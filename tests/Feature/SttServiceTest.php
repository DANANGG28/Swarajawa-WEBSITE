<?php

namespace Tests\Feature;

use App\Services\Ai\SttService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SttServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.stt.driver', 'groq');
        config()->set('services.groq.api_key', 'gsk_test');
        config()->set('services.groq.whisper_model', 'whisper-large-v3');
        config()->set('services.groq.transcription_url', 'https://api.groq.com/openai/v1/audio/transcriptions');
    }

    /**
     * Groq menolak `jw`; kode harus mengirim `jv`.
     */
    public function test_maps_javanese_language_codes_to_jv(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response([
                'text' => 'sugeng enjang',
                'segments' => [['avg_logprob' => -0.1, 'duration' => 2.0]],
            ]),
        ]);

        app(SttService::class)->transcribeWithGroq($this->audio(), 'jw');

        Http::assertSent(fn ($request): bool => $this->multipartField($request, 'language') === 'jv');
    }

    /**
     * Sebelumnya confidence dipatok 0.95 tanpa dasar. Groq tidak mengirim field
     * itu, jadi nilainya harus diturunkan dari `avg_logprob`.
     */
    public function test_confidence_derives_from_avg_logprob(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response([
                'text' => 'kula badhe matur',
                'segments' => [['avg_logprob' => -0.25, 'duration' => 3.0]],
            ]),
        ]);

        $result = app(SttService::class)->transcribeWithGroq($this->audio(), 'jv');

        $this->assertTrue($result['success']);
        $this->assertEqualsWithDelta(exp(-0.25), $result['confidence'], 0.001);
        $this->assertNotSame(0.95, $result['confidence']);
    }

    public function test_confidence_is_null_when_segments_absent(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response(['text' => 'tanpa segmen']),
        ]);

        $result = app(SttService::class)->transcribeWithGroq($this->audio(), 'jv');

        $this->assertTrue($result['success']);
        $this->assertNull($result['confidence']);
    }

    public function test_requests_verbose_json_for_segments(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response([
                'text' => 'tes',
                'segments' => [['avg_logprob' => -0.2, 'duration' => 1.0]],
            ]),
        ]);

        app(SttService::class)->transcribeWithGroq($this->audio(), 'jv');

        Http::assertSent(fn ($request): bool => $this->multipartField($request, 'response_format') === 'verbose_json');
    }

    /**
     * `tempnam()` menghasilkan nama tanpa ekstensi, dan Groq menolak berkas
     * tanpa ekstensi yang dikenal ("unsupported_audio_format"). Sebelum
     * diperbaiki, semua request `/api/speech/stt` jatuh ke mock.
     */
    public function test_base64_audio_keeps_extension_from_data_uri(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response([
                'text' => 'sugeng enjang',
                'segments' => [['avg_logprob' => -0.1, 'duration' => 2.0]],
            ]),
        ]);

        $b64 = 'data:audio/mpeg;base64,'.base64_encode('ID3fake-mp3-bytes');

        $result = app(SttService::class)->transcribe($b64, 'jv');

        $this->assertTrue($result['success'] ?? true);
        $this->assertSame('sugeng enjang', $result['transcript']);

        Http::assertSent(function ($request): bool {
            $filename = '';

            foreach ($request->data() as $part) {
                if (is_array($part) && ($part['name'] ?? null) === 'file') {
                    $filename = (string) ($part['filename'] ?? '');
                }
            }

            return str_ends_with($filename, '.mp3');
        });
    }

    public function test_base64_without_data_uri_defaults_to_wav_extension(): void
    {
        Http::fake([
            '*/audio/transcriptions' => Http::response([
                'text' => 'tes',
                'segments' => [['avg_logprob' => -0.1, 'duration' => 1.0]],
            ]),
        ]);

        app(SttService::class)->transcribe(base64_encode('RIFFfake-wav'), 'jv');

        Http::assertSent(function ($request): bool {
            foreach ($request->data() as $part) {
                if (is_array($part) && ($part['name'] ?? null) === 'file') {
                    return str_ends_with((string) ($part['filename'] ?? ''), '.wav');
                }
            }

            return false;
        });
    }

    public function test_reports_failure_on_error_status(): void
    {
        Http::fake(['*/audio/transcriptions' => Http::response(['error' => 'nope'], 500)]);

        $result = app(SttService::class)->transcribeWithGroq($this->audio(), 'jv');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('500', $result['error']);
    }

    /**
     * Request multipart menyimpan field sebagai daftar `name`/`contents`,
     * bukan array asosiatif seperti request JSON.
     */
    private function multipartField($request, string $name): mixed
    {
        foreach ($request->data() as $part) {
            if (is_array($part) && ($part['name'] ?? null) === $name) {
                return $part['contents'] ?? null;
            }
        }

        return null;
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('suara.wav', 'RIFFfakeaudio');
    }
}
