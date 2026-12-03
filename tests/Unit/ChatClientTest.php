<?php

namespace Tests\Unit;

use App\Services\Ai\ChatClient;
use App\Support\AiGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.base_url', 'https://ai.sinau-app.my.id/v1');
        config()->set('ai.api_key', 'test-key');
        config()->set('ai.model', 'ag/gemini-3-flash');
        config()->set('ai.fallback_models', ['gemini/gemini-3.5-flash-lite']);
    }

    public function test_gateway_url_normalization(): void
    {
        $cases = [
            'https://ai.sinau-app.my.id' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/v1' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/v1/' => 'https://ai.sinau-app.my.id/v1',
        ];

        foreach ($cases as $input => $expected) {
            $this->assertSame($expected, AiGateway::normalizeBaseUrl($input), "input: {$input}");
        }

        $this->assertSame('', AiGateway::normalizeBaseUrl(''));
        $this->assertSame('https://ai.sinau-app.my.id/v1/chat/completions', AiGateway::chatUrl('https://ai.sinau-app.my.id'));
        $this->assertSame('https://ai.sinau-app.my.id/v1/embeddings', AiGateway::embeddingsUrl('https://ai.sinau-app.my.id'));
    }

    public function test_default_chat_endpoint_is_the_gateway(): void
    {
        $this->assertSame('https://ai.sinau-app.my.id/v1', config('ai.base_url'));
        $this->assertSame('https://ai.sinau-app.my.id/v1', config('ai.embedding_base_url'));
    }

    /**
     * Gateway streaming by default. Tanpa `stream: false` dan `Accept: application/json`,
     * respons berupa SSE sehingga `choices.0.message.content` selalu null.
     */
    public function test_sends_stream_false_and_accepts_json(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'OK']]],
            ]),
        ]);

        $content = app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('OK', $content);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://ai.sinau-app.my.id/v1/chat/completions'
                && $request['stream'] === false
                && str_contains($request->header('Accept')[0] ?? '', 'application/json');
        });
    }

    public function test_returns_null_when_not_configured(): void
    {
        config()->set('ai.api_key', null);
        Http::fake();

        $this->assertNull(app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]));
        Http::assertNothingSent();
    }

    public function test_returns_null_on_http_error(): void
    {
        Http::fake(['*/chat/completions' => Http::response(['error' => 'nope'], 500)]);

        $this->assertNull(app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]));
    }

    public function test_passes_options_through(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response(['choices' => [['message' => ['content' => '{}']]]]),
        ]);

        app(ChatClient::class)->complete(
            [['role' => 'user', 'content' => 'hi']],
            ['temperature' => 0.3, 'response_format' => ['type' => 'json_object']],
        );

        Http::assertSent(fn ($request): bool => $request['temperature'] === 0.3
            && $request['response_format'] === ['type' => 'json_object']);
    }

    /**
     * Gateway membalas 404/503 untuk id model yang sudah dipensiunkan. Tanpa
     * cadangan, RagService menerima null dan menyajikan potongan korpus mentah
     * seolah-olah itu jawaban LLM.
     */
    public function test_falls_back_to_next_model_when_primary_is_unavailable(): void
    {
        Http::fake([
            '*/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Requested entity was not found.']], 503)
                ->push(['choices' => [['message' => ['content' => 'Jawaban cadangan.']]]], 200),
        ]);

        $content = app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('Jawaban cadangan.', $content);

        $models = [];
        Http::assertSent(function ($request) use (&$models): bool {
            $models[] = $request['model'];

            return true;
        });

        $this->assertSame(['ag/gemini-3-flash', 'gemini/gemini-3.5-flash-lite'], $models);
    }

    /**
     * Sebagian id lama dibalas HTTP 200 berisi catatan deprecasi, bukan error.
     * Catatan itu tidak boleh diteruskan ke siswa sebagai jawaban.
     */
    public function test_retired_model_notice_is_not_returned_as_answer(): void
    {
        Http::fake([
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'Gemini 3.5 Flash is no longer available. Please switch to Gemini 3.8.']]]], 200)
                ->push(['choices' => [['message' => ['content' => 'Nyuwun pangapunten, Pak.']]]], 200),
        ]);

        $content = app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('Nyuwun pangapunten, Pak.', $content);
    }

    public function test_returns_null_when_every_model_fails(): void
    {
        Http::fake(['*/chat/completions' => Http::response(['error' => 'boom'], 503)]);

        $this->assertNull(app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]));

        Http::assertSentCount(2);
    }

    /**
     * Gateway bisa mati total (DNS/refused/timeout). Tanpa cadangan Groq,
     * Voice Tutor kehilangan kemampuan menjawab dan hanya memakai template.
     */
    public function test_falls_back_to_groq_when_gateway_is_unreachable(): void
    {
        config()->set('services.groq.chat_url', 'https://api.groq.test/openai/v1/chat/completions');
        config()->set('services.groq.api_key', 'gsk_test');
        config()->set('services.groq.chat_model', 'qwen/qwen3.8-27b');

        Http::fake([
            'ai.sinau-app.my.id/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
            'api.groq.test/*' => Http::response(['choices' => [['message' => ['content' => 'Nyuwun pangapunten, Pak.']]]]),
        ]);

        $content = app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]);

        $this->assertSame('Nyuwun pangapunten, Pak.', $content);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.groq.test')
            && $request['model'] === 'qwen/qwen3.8-27b');
    }

    /**
     * Gateway yang membalas 5xx berarti hidup; jangan pindah provider, karena
     * galat model/gateway harus terlihat sebagai kegagalan, bukan dialihkan.
     */
    public function test_does_not_use_groq_when_gateway_answers_with_an_error(): void
    {
        config()->set('services.groq.chat_url', 'https://api.groq.test/openai/v1/chat/completions');
        config()->set('services.groq.api_key', 'gsk_test');

        Http::fake(['*/chat/completions' => Http::response(['error' => 'boom'], 503)]);

        $this->assertNull(app(ChatClient::class)->complete([['role' => 'user', 'content' => 'hi']]));

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'api.groq.test'));
    }

    /**
     * Groq membalas 400 `json_validate_failed` bila JSON terpotong batas token.
     * Request yang sama diulang tanpa mode JSON, dan parser tutor tetap bekerja.
     */
    public function test_groq_retries_without_json_mode_when_json_validation_fails(): void
    {
        config()->set('services.groq.chat_url', 'https://api.groq.test/openai/v1/chat/completions');
        config()->set('services.groq.api_key', 'gsk_test');

        Http::fake([
            'ai.sinau-app.my.id/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'),
            'api.groq.test/*' => Http::sequence()
                ->push(['error' => ['code' => 'json_validate_failed']], 400)
                ->push(['choices' => [['message' => ['content' => '{"balasan_teks":"Pintar!"}']]]], 200),
        ]);

        $content = app(ChatClient::class)->complete(
            [['role' => 'user', 'content' => 'hi']],
            ['response_format' => ['type' => 'json_object']],
        );

        $this->assertSame('{"balasan_teks":"Pintar!"}', $content);

        $requests = [];
        Http::assertSent(function ($request) use (&$requests): bool {
            if (str_contains($request->url(), 'api.groq.test')) {
                $requests[] = $request['response_format'] ?? null;
            }

            return true;
        });

        $this->assertSame([['type' => 'json_object'], null], $requests);
    }
}
