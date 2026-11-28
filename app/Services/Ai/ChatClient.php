<?php

namespace App\Services\Ai;

use App\Support\AiGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gateway LLM untuk chatbot maupun latihan suara.
 *
 * Gateway ini memakai format OpenAI, tapi mengaktifkan streaming secara default.
 * Request wajib mengirim `stream: false` supaya respons berupa JSON utuh, bukan
 * potongan SSE yang membuat `choices.0.message.content` selalu kosong.
 */
class ChatClient
{
    private readonly ?string $baseUrl;

    private readonly ?string $apiKey;

    private readonly int $timeout;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null, ?int $timeout = null)
    {
        $this->baseUrl = $baseUrl ?? config('ai.base_url');
        $this->apiKey = $apiKey ?? config('ai.api_key');
        $this->timeout = $timeout ?? (int) config('ai.timeout', 30);
    }

    public static function fromConfig(): self
    {
        return new self(
            config('ai.base_url') ?? config('ai.embedding_base_url'),
            config('ai.api_key') ?? config('ai.embedding_api_key'),
            (int) config('ai.timeout', 30),
        );
    }

    public function isConfigured(): bool
    {
        return AiGateway::chatUrl($this->baseUrl) !== '' && filled($this->apiKey);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function complete(array $messages, array $options = []): ?string
    {
        $url = AiGateway::chatUrl($this->baseUrl);

        if ($url === '' || empty($this->apiKey)) {
            return null;
        }

        try {
            $response = Http::withToken((string) $this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($url, array_merge([
                    'model' => config('ai.model', 'ag/gemini-3.8-flash'),
                    'messages' => $messages,
                    'stream' => false,
                ], $options));

            if (! $response->successful()) {
                Log::warning('ChatClient request failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');

            return is_string($content) && trim($content) !== '' ? $content : null;
        } catch (Throwable $e) {
            Log::warning('ChatClient exception', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
