<?php

namespace Tests\Unit;

use App\Services\Ai\EmbeddingService;
use App\Support\TextSimilarity;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmbeddingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.embedding_base_url', 'https://ai.test/v1');
        config()->set('ai.embedding_api_key', 'test-api-key');
        config()->set('ai.embedding_model', 'gemini/gemini-embedding-2');
        config()->set('ai.embedding_dimension', 3);
        config()->set('ai.embedding_retries', 1);
        config()->set('ai.embedding_pause_ms', 0);
    }

    public function test_embed_returns_float_array_on_success(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[0.123, -0.456, 0.789]])),
        ]);

        $vector = app(EmbeddingService::class)->embed('tes teks basa Jawa');

        $this->assertSame([0.123, -0.456, 0.789], $vector);
    }

    public function test_embed_returns_null_when_api_key_empty(): void
    {
        config()->set('ai.embedding_api_key', null);

        Http::fake();

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
        Http::assertNothingSent();
    }

    public function test_embed_returns_null_when_base_url_empty(): void
    {
        config()->set('ai.embedding_base_url', null);

        Http::fake();

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
        Http::assertNothingSent();
    }

    public function test_embed_returns_null_on_http_failure(): void
    {
        Http::fake([
            '*/embeddings' => Http::response(['error' => ['message' => 'nope']], 500),
        ]);

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
    }

    public function test_batch_embed_keeps_original_keys_and_order(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[1.0, 0.0, 0.0], [0.0, 1.0, 0.0]])),
        ]);

        $results = app(EmbeddingService::class)->batchEmbed([7 => 'kalimat satu', 9 => 'kalimat dua']);

        $this->assertSame([7, 9], array_keys($results));
        $this->assertSame([1.0, 0.0, 0.0], $results[7]);
        $this->assertSame([0.0, 1.0, 0.0], $results[9]);
    }

    /**
     * Proxy mengembalikan `index`; urutan array mentah tidak boleh dipercaya.
     */
    public function test_batch_embed_sorts_by_index_from_response(): void
    {
        Http::fake([
            '*/embeddings' => Http::response([
                'data' => [
                    ['object' => 'embedding', 'index' => 1, 'embedding' => [0.0, 1.0, 0.0]],
                    ['object' => 'embedding', 'index' => 0, 'embedding' => [1.0, 0.0, 0.0]],
                ],
            ]),
        ]);

        $results = app(EmbeddingService::class)->batchEmbed([10 => 'satu', 11 => 'dua']);

        $this->assertSame([1.0, 0.0, 0.0], $results[10]);
        $this->assertSame([0.0, 1.0, 0.0], $results[11]);
    }

    /**
     * Tanpa `dimensions`, gateway mengembalikan 3072 dimensi dan insert ke
     * kolom `vector(768)` gagal.
     */
    public function test_embed_requests_configured_dimensions(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[0.1, 0.2, 0.3]])),
        ]);

        app(EmbeddingService::class)->embed('tes teks');

        Http::assertSent(function ($request): bool {
            return $request['dimensions'] === 3
                && $request['model'] === 'gemini/gemini-embedding-2'
                && $request['input'] === 'tes teks'
                && $request->hasHeader('Authorization', 'Bearer test-api-key');
        });
    }

    public function test_batch_embed_sends_array_input_with_dimensions(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[0.1, 0.2, 0.3], [0.4, 0.5, 0.6]])),
        ]);

        app(EmbeddingService::class)->batchEmbed(['satu', 'dua']);

        Http::assertSent(function ($request): bool {
            return $request['input'] === ['satu', 'dua']
                && $request['dimensions'] === 3;
        });
    }

    public function test_embed_returns_null_when_dimension_mismatch(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[0.1, 0.2]])),
        ]);

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
    }

    public function test_batch_embed_chunks_requests(): void
    {
        Http::fake([
            '*/embeddings' => Http::response($this->response([[1.0, 0.0, 0.0], [0.0, 1.0, 0.0]])),
        ]);

        $results = app(EmbeddingService::class)->batchEmbed(['a', 'b', 'c', 'd'], 2);

        $this->assertCount(4, $results);
        Http::assertSentCount(2);
    }

    public function test_retries_on_429_then_succeeds(): void
    {
        config()->set('ai.embedding_retries', 3);
        config()->set('ai.embedding_retry_backoff', 1);

        Http::fake([
            '*/embeddings' => Http::sequence()
                ->push(['error' => ['message' => 'quota (reset after 1s)']], 429)
                ->push($this->response([[0.1, 0.2, 0.3]]), 200),
        ]);

        $vector = app(EmbeddingService::class)->embed('tes teks');

        $this->assertSame([0.1, 0.2, 0.3], $vector);
        Http::assertSentCount(2);
    }

    public function test_gives_up_after_retry_budget(): void
    {
        config()->set('ai.embedding_retries', 2);
        config()->set('ai.embedding_retry_backoff', 1);

        Http::fake([
            '*/embeddings' => Http::response(['error' => ['message' => 'quota']], 429),
        ]);

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
        Http::assertSentCount(2);
    }

    public function test_does_not_retry_on_client_error(): void
    {
        config()->set('ai.embedding_retries', 5);

        Http::fake([
            '*/embeddings' => Http::response(['error' => ['message' => 'bad model']], 404),
        ]);

        $this->assertNull(app(EmbeddingService::class)->embed('tes teks'));
        Http::assertSentCount(1);
    }

    public function test_base_url_is_normalized_to_v1(): void
    {
        $cases = [
            'https://ai.sinau-app.my.id' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/v1' => 'https://ai.sinau-app.my.id/v1',
            'https://ai.sinau-app.my.id/v1/' => 'https://ai.sinau-app.my.id/v1',
            '' => '',
        ];

        foreach ($cases as $input => $expected) {
            $this->assertSame($expected, EmbeddingService::normalizeBaseUrl($input), "input: {$input}");
        }
    }

    public function test_requests_go_to_gateway_embeddings_path(): void
    {
        config()->set('ai.embedding_base_url', 'https://ai.sinau-app.my.id');

        Http::fake([
            '*/embeddings' => Http::response($this->response([[0.1, 0.2, 0.3]])),
        ]);

        app(EmbeddingService::class)->embed('tes');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://ai.sinau-app.my.id/v1/embeddings');
    }

    public function test_cosine_similarity_calculation(): void
    {
        $this->assertEqualsWithDelta(1.0, TextSimilarity::cosine([1.0, 2.0, 3.0], [1.0, 2.0, 3.0]), 0.0001);
        $this->assertEqualsWithDelta(0.0, TextSimilarity::cosine([1.0, 0.0], [0.0, 1.0]), 0.0001);
        $this->assertEqualsWithDelta(-1.0, TextSimilarity::cosine([1.0, 0.0], [-1.0, 0.0]), 0.0001);
        $this->assertEquals(0.0, TextSimilarity::cosine([], []));
        $this->assertEquals(0.0, TextSimilarity::cosine([1.0], [1.0, 2.0]));
    }

    /**
     * @param  array<int, array<int, float>>  $vectors
     */
    private function response(array $vectors): array
    {
        return [
            'object' => 'list',
            'data' => array_map(fn (array $v, int $i): array => [
                'object' => 'embedding',
                'index' => $i,
                'embedding' => $v,
            ], $vectors, array_keys($vectors)),
        ];
    }
}
