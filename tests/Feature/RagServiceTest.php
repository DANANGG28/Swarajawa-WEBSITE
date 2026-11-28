<?php

namespace Tests\Feature;

use App\Models\Korpus;
use App\Services\Ai\RagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RagServiceTest extends TestCase
{
    use RefreshDatabase;

    private function seedKorpus(): void
    {
        Korpus::create([
            'judul' => 'Unggah-ungguh mangan nedha dhahar',
            'kategori' => 'unggah-ungguh',
            'konten' => 'Mangan kalebu ngoko, nedha krama, dhahar krama inggil kanggo wong sing diajeni.',
        ]);
    }

    public function test_in_scope_question_is_answered_from_corpus(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Mangan ngoko, nedha krama, dhahar krama inggil.']],
                ],
            ]),
        ]);

        $this->seedKorpus();

        $hasil = app(RagService::class)->ask('beda mangan nedha dhahar');

        $this->assertTrue($hasil['dijawab']);
        $this->assertNotEmpty($hasil['sumber']);
        $this->assertStringContainsString('dhahar', $hasil['jawaban']);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/chat/completions'));
    }

    public function test_indonesian_question_matches_javanese_corpus_via_synonyms(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Nalika matur marang guru, gunakna basa krama alus.']],
                ],
            ]),
        ]);

        Korpus::create([
            'judul' => 'Unggah-ungguh matur marang guru',
            'kategori' => 'unggah-ungguh',
            'konten' => 'Nalika matur marang guru, gunakna basa krama alus. Tembung kula lan panjenengan minangka tuladha.',
        ]);

        $hasil = app(RagService::class)->ask('kalau bicara ke guru pakai bahasa apa');

        $this->assertTrue($hasil['dijawab']);
        $this->assertNotEmpty($hasil['sumber']);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/chat/completions'));
    }

    public function test_out_of_scope_question_is_refused_by_llm(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => RagService::REFUSAL_TOKEN]],
                ],
            ]),
        ]);

        $this->seedKorpus();

        $hasil = app(RagService::class)->ask('resep kue coklat');

        $this->assertFalse($hasil['dijawab']);
        $this->assertSame([], $hasil['sumber']);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/chat/completions'));
    }

    public function test_llm_refusal_token_turns_into_refusal(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => RagService::REFUSAL_TOKEN]],
                ],
            ]),
        ]);

        $this->seedKorpus();

        $hasil = app(RagService::class)->ask('beda mangan nedha dhahar');

        $this->assertFalse($hasil['dijawab']);
        $this->assertSame([], $hasil['sumber']);
    }

    public function test_falls_back_to_raw_retrieval_when_llm_fails(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response('boom', 500),
        ]);

        $this->seedKorpus();

        $hasil = app(RagService::class)->ask('beda mangan nedha dhahar');

        $this->assertTrue($hasil['dijawab']);
        $this->assertStringContainsString('Mangan kalebu ngoko', $hasil['jawaban']);
        $this->assertNotEmpty($hasil['sumber']);
    }

    public function test_falls_back_when_provider_not_configured(): void
    {
        config()->set('ai.base_url', null);
        config()->set('ai.embedding_base_url', null);
        config()->set('ai.embedding_api_key', null);
        Http::fake();

        $this->seedKorpus();

        $hasil = app(RagService::class)->ask('beda mangan nedha dhahar');

        $this->assertTrue($hasil['dijawab']);
        $this->assertStringContainsString('Mangan kalebu ngoko', $hasil['jawaban']);
        Http::assertNothingSent();
    }

    /**
     * Skor kosinus teks Jawa relevan ~0.67-0.73. Dengan ambang keyword 0.75,
     * jalur vektor selalu menolak walau konteksnya tepat.
     */
    public function test_vector_fallback_accepts_relevant_score_below_keyword_threshold(): void
    {
        config()->set('ai.base_url', null);
        config()->set('ai.embedding_base_url', 'https://ai.test/v1');
        config()->set('ai.embedding_api_key', 'fake-key');

        $dimension = (int) config('ai.embedding_dimension');

        $corpusVector = array_fill(0, $dimension, 0.0);
        $corpusVector[0] = 1.0;

        // Kosinus 0.7: di atas ambang vektor (0.6) tapi di bawah ambang keyword (0.75).
        $queryVector = array_fill(0, $dimension, 0.0);
        $queryVector[0] = 0.7;
        $queryVector[1] = sqrt(1 - 0.49);

        Http::fake([
            '*/embeddings' => Http::response([
                'data' => [['object' => 'embedding', 'index' => 0, 'embedding' => $queryVector]],
            ]),
        ]);

        Korpus::create([
            'judul' => 'Krama inggil marang guru',
            'kategori' => 'unggah-ungguh',
            'konten' => 'Nalika matur dhateng guru gunakaken krama inggil.',
            'embedding' => $corpusVector,
        ]);

        $hasil = app(RagService::class)->ask('piye carane matur marang guru');

        $this->assertTrue($hasil['dijawab']);
        $this->assertEqualsWithDelta(0.7, $hasil['skor_tertinggi'], 0.01);
        $this->assertGreaterThanOrEqual(RagService::VECTOR_FALLBACK_THRESHOLD, $hasil['skor_tertinggi']);
        $this->assertLessThan(RagService::FALLBACK_THRESHOLD, $hasil['skor_tertinggi']);
    }

    public function test_vector_fallback_refuses_unrelated_question(): void
    {
        config()->set('ai.base_url', null);
        config()->set('ai.embedding_base_url', 'https://ai.test/v1');
        config()->set('ai.embedding_api_key', 'fake-key');

        $corpus = array_fill(0, (int) config('ai.embedding_dimension'), 0.0);
        $corpus[0] = 1.0;

        $query = array_fill(0, (int) config('ai.embedding_dimension'), 0.0);
        $query[1] = 1.0;

        Http::fake([
            '*/embeddings' => Http::response([
                'data' => [['object' => 'embedding', 'index' => 0, 'embedding' => $query]],
            ]),
        ]);

        Korpus::create([
            'judul' => 'Krama inggil marang guru',
            'kategori' => 'unggah-ungguh',
            'konten' => 'Nalika matur dhateng guru gunakaken krama inggil.',
            'embedding' => $corpus,
        ]);

        $hasil = app(RagService::class)->ask('resep kue coklat');

        $this->assertFalse($hasil['dijawab']);
    }

    public function test_vector_retrieval_flow_when_embeddings_succeed(): void
    {
        config()->set('ai.embedding_base_url', 'https://ai.test/v1');
        config()->set('ai.embedding_api_key', 'fake-key');

        $dimension = (int) config('ai.embedding_dimension');
        $corpusVector = array_fill(0, $dimension, 0.0);
        $corpusVector[0] = 1.0;

        Http::fake([
            '*/embeddings' => Http::response([
                'data' => [
                    ['object' => 'embedding', 'index' => 0, 'embedding' => $corpusVector],
                ],
            ]),
            '*/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Wangsulan saking korpus vektor.']],
                ],
            ]),
        ]);

        Korpus::create([
            'judul' => 'Topik Vektor Jawa',
            'kategori' => 'tata-basa',
            'konten' => 'Konten tata basa adhedhasar vektor.',
            'sumber' => 'Bausastra Jawa',
            'embedding' => $corpusVector,
        ]);

        $hasil = app(RagService::class)->ask('pertanyaan tentang tata basa');

        $this->assertTrue($hasil['dijawab']);
        $this->assertSame('Wangsulan saking korpus vektor.', $hasil['jawaban']);
        $this->assertNotEmpty($hasil['sumber']);
        $this->assertSame('Topik Vektor Jawa', $hasil['sumber'][0]['judul']);
    }
}
