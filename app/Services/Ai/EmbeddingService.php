<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Embedding lewat gateway OpenAI-compatible (`POST /v1/embeddings`).
 *
 * Dimensi diminta eksplisit lewat field `dimensions` agar cocok dengan kolom
 * `korpus.embedding` bertipe `vector(768)`.
 */
class EmbeddingService
{
    private string $baseUrl;

    private ?string $apiKey;

    private string $model;

    private int $dimension;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = self::normalizeBaseUrl((string) config('ai.embedding_base_url'));
        $this->apiKey = config('ai.embedding_api_key');
        $this->model = (string) config('ai.embedding_model', 'gemini/gemini-embedding-2');
        $this->dimension = (int) config('ai.embedding_dimension', 768);
        $this->timeout = (int) config('ai.timeout', 30);
    }

    /**
     * Terima `https://host`, `https://host/`, atau `https://host/v1` dan
     * kembalikan bentuk yang selalu diakhiri `/v1`.
     */
    public static function normalizeBaseUrl(string $url): string
    {
        $url = rtrim(trim($url), '/');

        if ($url === '') {
            return '';
        }

        return str_ends_with($url, '/v1') ? $url : $url.'/v1';
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && ! empty($this->apiKey);
    }

    /**
     * Embed satu teks menjadi vektor.
     *
     * @return array<float>|null
     */
    public function embed(string $text): ?array
    {
        $text = trim($text);

        if ($text === '' || ! $this->isConfigured()) {
            return null;
        }

        try {
            $response = $this->request($text);

            if ($response === null) {
                return null;
            }

            return $this->parse($response)[0] ?? null;
        } catch (Throwable $e) {
            Log::warning('EmbeddingService embed exception', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Embed banyak teks sekaligus, dipotong per batch.
     *
     * @param  array<int|string, string>  $texts
     * @return array<int|string, array<float>|null>
     */
    public function batchEmbed(array $texts, int $batchSize = 50): array
    {
        if (empty($texts)) {
            return [];
        }

        if (! $this->isConfigured()) {
            return array_fill_keys(array_keys($texts), null);
        }

        $results = [];
        $pause = max(0, (int) config('ai.embedding_pause_ms', 2000));
        $first = true;

        foreach (array_chunk($texts, $batchSize, true) as $chunk) {
            if (! $first && $pause > 0) {
                usleep($pause * 1000);
            }

            $first = false;

            $vectors = $this->embedChunk(array_values($chunk));

            $keys = array_keys($chunk);
            foreach ($keys as $i => $key) {
                $results[$key] = $vectors[$i] ?? null;
            }
        }

        return $results;
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<float>|null>
     */
    private function embedChunk(array $texts): array
    {
        $nulls = array_fill(0, count($texts), null);

        try {
            $response = $this->request(count($texts) === 1 ? $texts[0] : $texts);

            if ($response === null) {
                return $nulls;
            }

            return array_replace($nulls, array_slice($this->parse($response), 0, count($texts)));
        } catch (Throwable $e) {
            Log::warning('EmbeddingService batchEmbed exception', [
                'message' => $e->getMessage(),
            ]);

            return $nulls;
        }
    }

    /**
     * Kirim satu request ke gateway; null bila tetap gagal setelah retry.
     *
     * Gateway meneruskan kuota Gemini, yang membalas 429 dengan reset ~8 detik.
     * Tanpa retry, satu batch yang kena limit menggagalkan 50 baris korpus.
     */
    private function request(string|array $input): ?Response
    {
        $attempts = max(1, (int) config('ai.embedding_retries', 5));
        $backoff = max(1, (int) config('ai.embedding_retry_backoff', 10));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $response = Http::withToken((string) $this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post($this->baseUrl.'/embeddings', [
                    'model' => $this->model,
                    'input' => $input,
                    'dimensions' => $this->dimension,
                ]);

            if ($response->successful()) {
                return $response;
            }

            if (! $this->isRetryable($response) || $attempt === $attempts) {
                Log::warning('EmbeddingService request failed', [
                    'status' => $response->status(),
                    'attempt' => $attempt,
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return null;
            }

            $delay = $this->retryDelay($response, $backoff * $attempt);
            Log::info('EmbeddingService retry', [
                'status' => $response->status(),
                'attempt' => $attempt,
                'delay' => $delay,
            ]);

            sleep($delay);
        }

        return null;
    }

    private function isRetryable(Response $response): bool
    {
        return in_array($response->status(), [429, 500, 502, 503, 504], true);
    }

    /**
     * Hormati `Retry-After` bila ada, kalau tidak pakai backoff linear.
     */
    private function retryDelay(Response $response, int $fallback): int
    {
        $header = $response->header('Retry-After');

        if (is_numeric($header)) {
            return max(1, (int) $header);
        }

        if (preg_match('/reset after (\d+)s/', (string) $response->body(), $matches) === 1) {
            return max(1, (int) $matches[1]);
        }

        return max(1, $fallback);
    }

    /**
     * Ubah respons menjadi daftar vektor yang sudah divalidasi dimensinya.
     *
     * @return array<int, array<float>|null>
     */
    private function parse(Response $response): array
    {
        $data = $response->json('data');

        if (! is_array($data)) {
            Log::warning('EmbeddingService respons tanpa data', [
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return [];
        }

        usort($data, fn (array $a, array $b): int => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        return array_map(fn (array $row): ?array => $this->toVector($row['embedding'] ?? null), $data);
    }

    /**
     * @return array<float>|null
     */
    private function toVector(mixed $values): ?array
    {
        if (! is_array($values) || count($values) !== $this->dimension) {
            return null;
        }

        return array_map('floatval', array_values($values));
    }
}
