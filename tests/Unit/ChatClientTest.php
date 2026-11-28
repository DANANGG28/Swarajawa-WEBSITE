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
        config()->set('ai.model', 'ag/gemini-3.8-flash');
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
}
