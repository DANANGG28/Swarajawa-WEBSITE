<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat kini terikat pada susunan soal saat diterbitkan.
 *
 * - `sidik_soal` menyimpan hash id seluruh soal topik pada saat terbit.
 *   Sertifikat dianggap kedaluwarsa bila sidik ini berbeda dari sidik soal
 *   saat ini (guru menambah/menghapus soal).
 * - Satu siswa boleh punya lebih dari satu baris sertifikat per topik (riwayat
 *   versi); jumlah baris "berlaku" tetap dijamin satu lewat indeks unik
 *   parsial `sertifikat_siswa_satu_berlaku` (berlaku = true).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat_siswa', function (Blueprint $table): void {
            $table->string('sidik_soal', 64)->nullable()->after('kode_verifikasi');
            $table->boolean('berlaku')->default(true)->after('sidik_soal');
        });

        $this->isiSidikSertifikatLama();

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // Indeks unik parsial: hanya baris yang masih berlaku yang harus unik.
            DB::statement('ALTER TABLE sertifikat_siswa DROP CONSTRAINT IF EXISTS sertifikat_siswa_siswa_id_topik_id_unique');
            DB::statement('CREATE UNIQUE INDEX sertifikat_siswa_satu_berlaku ON sertifikat_siswa (siswa_id, topik_id) WHERE berlaku');
        } else {
            // SQLite (dipakai tes): tabel dibangun ulang tanpa unik gabungan.
            Schema::table('sertifikat_siswa', function (Blueprint $table): void {
                $table->dropUnique(['siswa_id', 'topik_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS sertifikat_siswa_satu_berlaku');
            DB::statement('ALTER TABLE sertifikat_siswa ADD CONSTRAINT sertifikat_siswa_siswa_id_topik_id_unique UNIQUE (siswa_id, topik_id)');
        } else {
            Schema::table('sertifikat_siswa', function (Blueprint $table): void {
                $table->unique(['siswa_id', 'topik_id']);
            });
        }

        Schema::table('sertifikat_siswa', function (Blueprint $table): void {
            $table->dropColumn(['sidik_soal', 'berlaku']);
        });
    }

    /**
     * Sertifikat lama diberi sidik soal saat ini supaya tidak mendadak gugur
     * hanya karena migrasi; mereka baru gugur ketika guru mengubah soalnya.
     */
    private function isiSidikSertifikatLama(): void
    {
        $perTopik = DB::table('sertifikat_siswa')->select('topik_id')->distinct()->pluck('topik_id');

        foreach ($perTopik as $topikId) {
            $soalIds = DB::table('soal')
                ->join('level_materi', 'level_materi.id', '=', 'soal.level_materi_id')
                ->where('level_materi.topik_id', $topikId)
                ->pluck('soal.id')
                ->map(fn ($id): string => (string) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            DB::table('sertifikat_siswa')
                ->where('topik_id', $topikId)
                ->update(['sidik_soal' => hash('sha256', implode('|', $soalIds))]);
        }
    }
};
