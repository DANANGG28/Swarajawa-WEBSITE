<?php

use App\Models\ProgresSiswa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memulihkan constraint yang hilang saat konversi PK ke UUID.
 *
 * `2026_12_02_000002` mengganti tipe kolom FK dengan
 * `DROP COLUMN` + `ADD COLUMN`, sehingga Postgres ikut membuang NOT NULL,
 * unique index, dan index gabungan yang memuat kolom tersebut. Akibatnya
 * `POST /api/auth/siswa/register` gagal 500: `ProgresService::initialize()`
 * memakai `upsert(..., ['siswa_id', 'level_materi_id'])`, dan Postgres menolak
 * `ON CONFLICT` tanpa unique constraint yang cocok.
 *
 * Migrasi ini idempoten dan hanya menyentuh tabel yang kolomnya sudah uuid,
 * jadi aman dijalankan pada database hasil konversi maupun instalasi baru
 * (yang di sana semuanya sudah ada dan setiap langkah dilewati).
 */
return new class extends Migration
{
    /**
     * Kolom FK yang di skema baru wajib terisi.
     *
     * @var array<string, array<int, string>>
     */
    private const WAJIB_TERISI = [
        'chat_messages' => ['chat_session_id'],
        'chat_sessions' => ['siswa_id'],
        'exp' => ['siswa_id'],
        'jawaban_siswa' => ['siswa_id', 'soal_id'],
        'pembahasan' => ['level_materi_id'],
        'progres_siswa' => ['siswa_id', 'level_materi_id'],
        'sertifikat_siswa' => ['siswa_id', 'topik_id'],
        'soal' => ['level_materi_id'],
        'strek' => ['siswa_id'],
    ];

    /** @var array<string, array{0: array<int, string>, 1: string}> */
    private const UNIK = [
        'exp' => [['siswa_id'], 'exp_siswa_id_unique'],
        'jawaban_siswa' => [['siswa_id', 'soal_id'], 'jawaban_siswa_siswa_id_soal_id_unique'],
        'progres_siswa' => [['siswa_id', 'level_materi_id'], 'progres_siswa_siswa_id_level_materi_id_unique'],
        'sertifikat_siswa' => [['siswa_id', 'topik_id'], 'sertifikat_siswa_siswa_id_topik_id_unique'],
        'strek' => [['siswa_id'], 'strek_siswa_id_unique'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->pulihkanWajibTerisi();
        $this->pulihkanUnik();

        // Index gabungan pada kolom yang ikut di-drop saat konversi tipe.
        DB::statement('CREATE INDEX IF NOT EXISTS pembahasan_level_materi_id_urutan_index ON pembahasan (level_materi_id, urutan)');
        DB::statement('CREATE INDEX IF NOT EXISTS soal_level_materi_id_urutan_index ON soal (level_materi_id, urutan)');

        // Akun yang lahir selama jendela bug punya progres kosong; tanpa
        // langkah ini mereka selamanya terkunci di level pertama.
        $this->lengkapiProgresKosong();
    }

    public function down(): void
    {
        // Constraint ini milik skema, bukan perubahan data; membuangnya lagi
        // akan mengembalikan bug yang diperbaiki migrasi ini.
    }

    /**
     * `SET NOT NULL` hanya dipasang bila memang tidak ada baris kosong.
     * Bila ada, kolom dibiarkan nullable: registrasi tetap pulih lewat unique
     * index, dan baris lama tidak dirusak atau ditebak isinya.
     */
    private function pulihkanWajibTerisi(): void
    {
        foreach (self::WAJIB_TERISI as $tabel => $kolomList) {
            foreach ($kolomList as $kolom) {
                if (! $this->kolomAda($tabel, $kolom)) {
                    continue;
                }

                $nullable = DB::table('information_schema.columns')
                    ->where('table_schema', 'public')
                    ->where('table_name', $tabel)
                    ->where('column_name', $kolom)
                    ->value('is_nullable');

                if ($nullable !== 'YES') {
                    continue;
                }

                if (DB::table($tabel)->whereNull($kolom)->exists()) {
                    continue;
                }

                DB::statement("ALTER TABLE {$tabel} ALTER COLUMN {$kolom} SET NOT NULL");
            }
        }
    }

    private function pulihkanUnik(): void
    {
        foreach (self::UNIK as $tabel => [$kolomList, $namaIndex]) {
            foreach ($kolomList as $kolom) {
                if (! $this->kolomAda($tabel, $kolom)) {
                    continue 2;
                }
            }

            // Baris duplikat tidak dihapus: data lama lebih berharga daripada
            // deploy yang rapi, dan pemilihan baris "pemenang" butuh keputusan
            // operator. Index dilewati supaya migrasi tidak menggagalkan deploy.
            if ($this->adaDuplikat($tabel, $kolomList)) {
                fwrite(STDERR, "  ! {$tabel}: baris duplikat pada (".implode(', ', $kolomList)."), index unik dilewati.\n");

                continue;
            }

            DB::statement(
                "CREATE UNIQUE INDEX IF NOT EXISTS {$namaIndex} ON {$tabel} (".implode(', ', $kolomList).')'
            );
        }
    }

    /**
     * @param  array<int, string>  $kolomList
     */
    private function adaDuplikat(string $tabel, array $kolomList): bool
    {
        return DB::table($tabel)
            ->select($kolomList)
            ->groupBy($kolomList)
            ->havingRaw('count(*) > 1')
            ->exists();
    }

    private function kolomAda(string $tabel, string $kolom): bool
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', $tabel)
            ->where('column_name', $kolom)
            ->exists();
    }

    /**
     * Lengkapi progres untuk siswa yang belum punya satu baris pun.
     *
     * Hanya menyentuh siswa tanpa progres sama sekali: siswa yang sudah
     * berjalan tidak diubah statusnya, supaya level yang sudah dibuka tidak
     * mundur ke "berjalan". Penulisan lewat model supaya `kode` dan UUIDv7
     * ikut terisi lewat jalur yang sama dengan aplikasi.
     */
    private function lengkapiProgresKosong(): void
    {
        $levels = DB::table('level_materi')->orderBy('urutan')->get(['id']);

        if ($levels->isEmpty()) {
            return;
        }

        $tanpaProgres = DB::table('siswa')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('progres_siswa')
                ->whereColumn('progres_siswa.siswa_id', 'siswa.id'))
            ->pluck('id');

        foreach ($tanpaProgres as $siswaId) {
            foreach ($levels as $index => $level) {
                ProgresSiswa::create([
                    'siswa_id' => $siswaId,
                    'level_materi_id' => $level->id,
                    'status' => $index === 0 ? ProgresSiswa::STATUS_BERJALAN : ProgresSiswa::STATUS_TERKUNCI,
                ]);
            }
        }

        if ($tanpaProgres->isNotEmpty()) {
            fwrite(STDERR, "  + progres dilengkapi untuk {$tanpaProgres->count()} siswa.\n");
        }
    }
};
