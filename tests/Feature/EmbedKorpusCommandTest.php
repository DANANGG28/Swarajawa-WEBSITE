<?php

namespace Tests\Feature;

use App\Models\Korpus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmbedKorpusCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ai.embedding_base_url', 'https://ai.test/v1');
        config()->set('ai.embedding_api_key', 'test-key');
    }

    public function test_command_fails_when_embedding_not_configured(): void
    {
        config()->set('ai.embedding_api_key', null);
        config()->set('ai.embedding_base_url', null);

        $this->artisan('korpus:embed')
            ->expectsOutputToContain('Endpoint/key embedding belum dikonfigurasi')
            ->assertExitCode(1);
    }

    public function test_command_embeds_records_successfully(): void
    {
        $dimension = (int) config('ai.embedding_dimension');
        $first = array_fill(0, $dimension, 0.1);
        $second = array_fill(0, $dimension, 0.4);

        Korpus::create(['judul' => 'Entri 1', 'kategori' => 'umum', 'konten' => 'Konten nomer siji.']);
        Korpus::create(['judul' => 'Entri 2', 'kategori' => 'umum', 'konten' => 'Konten nomer loro.']);

        Http::fake([
            '*/embeddings' => Http::response([
                'data' => [
                    ['object' => 'embedding', 'index' => 0, 'embedding' => $first],
                    ['object' => 'embedding', 'index' => 1, 'embedding' => $second],
                ],
            ]),
        ]);

        $this->artisan('korpus:embed')
            ->expectsOutputToContain('Menghasilkan embedding untuk 2 entri korpus...')
            ->assertExitCode(0);

        $records = Korpus::orderBy('id')->get();
        $this->assertEquals($first, $records[0]->embedding);
        $this->assertEquals($second, $records[1]->embedding);
    }

    public function test_command_skips_records_that_already_have_embedding(): void
    {
        $dimension = (int) config('ai.embedding_dimension');

        Korpus::create([
            'judul' => 'Sudah ada',
            'kategori' => 'umum',
            'konten' => 'Punya vektor.',
            'embedding' => array_fill(0, $dimension, 0.5),
        ]);

        Http::fake();

        $this->artisan('korpus:embed')
            ->expectsOutputToContain('Tidak ada entri korpus yang perlu di-embed.')
            ->assertExitCode(0);

        Http::assertNothingSent();
    }
}
