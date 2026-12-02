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
    public const DEFAULT_MODEL = 'ag/gemini-3-flash';

    /**
     * Jawaban gateway yang menandakan id model tidak dilayani lagi. Gateway
     * membalas 404 untuk sebagian id, tapi untuk id lama membalas 200 berisi
     * catatan deprecasi; teks itu tidak boleh diteruskan sebagai jawaban.
     *
     * @var array<int, string>
     */
    private const UNAVAILABLE_MARKERS = [
        'no longer available',
        'requested entity was not found',
        'model not found',
    ];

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

        foreach ($this->candidates($options) as $model) {
            $content = $this->request($url, $messages, ['model' => $model] + $options);

            if ($content !== null) {
                return $content;
            }
        }

        return null;
    }

    /**
     * Model yang dicoba berurutan: model eksplisit (bila ada), model utama,
     * lalu cadangan. Duplikat dibuang supaya model yang gagal tidak diulang.
     *
     * @param  array<string, mixed>  $options
     * @return array<int, string>
     */
    private function candidates(array $options): array
    {
        $models = [
            (string) ($options['model'] ?? ''),
            (string) config('ai.model', ''),
            ...(array) config('ai.fallback_models', []),
        ];

        $models = array_values(array_unique(array_filter(
            array_map(fn ($m): string => trim((string) $m), $models),
            fn (string $m): bool => $m !== '',
        )));

        return $models === [] ? [self::DEFAULT_MODEL] : $models;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $payload
     */
    private function request(string $url, array $messages, array $payload): ?string
    {
        try {
            $response = Http::withToken((string) $this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($url, array_merge([
                    'messages' => $messages,
                    'stream' => false,
                ], $payload));

            if (! $response->successful()) {
                Log::warning('ChatClient request failed', [
                    'model' => $payload['model'] ?? null,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return null;
            }

            $content = $response->json('choices.0.message.content');

            if (! is_string($content) || trim($content) === '') {
                Log::warning('ChatClient empty content', ['model' => $payload['model'] ?? null]);

                return null;
            }

            if ($this->isUnavailableNotice($content)) {
                Log::warning('ChatClient model unavailable', [
                    'model' => $payload['model'] ?? null,
                    'body' => mb_substr($content, 0, 200),
                ]);

                return null;
            }

            return $content;
        } catch (Throwable $e) {
            Log::warning('ChatClient exception', [
                'model' => $payload['model'] ?? null,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function isUnavailableNotice(string $content): bool
    {
        $content = mb_strtolower($content);

        foreach (self::UNAVAILABLE_MARKERS as $marker) {
            if (str_contains($content, $marker)) {
                return true;
            }
        }

        return false;
    }
}
