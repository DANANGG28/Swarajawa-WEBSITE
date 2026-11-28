<?php

namespace App\Console\Commands;

use App\Models\Korpus;
use App\Services\Ai\EmbeddingService;
use Illuminate\Console\Command;

class EmbedKorpusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'korpus:embed {--force : Timpa embedding yang sudah ada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and store vector embeddings for korpus records using Google gemini-embedding-2';

    /**
     * Execute the console command.
     */
    public function handle(EmbeddingService $embeddingService): int
    {
        if (! $embeddingService->isConfigured()) {
            $this->error('Endpoint/key embedding belum dikonfigurasi. Isi AI_PROVIDER_BASE_URL dan AI_PROVIDER_API_KEY di .env.');

            return self::FAILURE;
        }

        $query = Korpus::query();
        if (! $this->option('force')) {
            $query->whereNull('embedding');
        }

        $total = $query->count();
        if ($total === 0) {
            $this->info('Tidak ada entri korpus yang perlu di-embed.');

            return self::SUCCESS;
        }

        $this->info("Menghasilkan embedding untuk {$total} entri korpus...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $failed = 0;

        $query->chunkById(50, function ($records) use ($embeddingService, $bar, &$failed): void {
            $texts = [];
            foreach ($records as $record) {
                $texts[$record->id] = "{$record->judul}\nKategori: {$record->kategori}\n{$record->konten}";
            }

            $vectors = $embeddingService->batchEmbed($texts);

            foreach ($records as $record) {
                $vector = $vectors[$record->id] ?? null;

                if ($vector === null) {
                    $failed++;
                } else {
                    $record->update(['embedding' => $vector]);
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();

        if ($failed > 0) {
            $this->error("{$failed} dari {$total} entri gagal di-embed. Jalankan ulang perintah ini untuk mencoba sisanya.");

            return self::FAILURE;
        }

        $this->info('Proses embedding korpus selesai.');

        return self::SUCCESS;
    }
}
