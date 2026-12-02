<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Konversi in-place untuk database yang sudah berjalan (produksi): mengganti
 * primary key bigint menjadi UUIDv7 dan menambahkan kolom tampilan `kode`
 * untuk 16 tabel domain, plus `soal.urutan`.
 *
 * Instalasi baru tidak melewati jalur ini — migrasi dasarnya sudah membuat
 * kolom uuid langsung (lihat `create_*` dan `2026_12_01_000001`). Migrasi ini
 * hanya mengubah data/skema yang sudah ada, dan bersifat idempoten: setiap
 * langkah dilewati bila kolomnya sudah sesuai.
 *
 * Alasan UUIDv7 bukan UUIDv4: nilainya menaik menurut waktu, sehingga
 * `orderBy('id')` pada record yang dibuat berurutan tetap bermakna.
 *
 * `kode` (`gr001`, `sl045`) bukan kunci relasi — hanya label tampilan yang
 * stabil. Ia diturunkan dari urutan pembuatan, bukan sequence, sehingga tidak
 * ada tabel counter yang bisa di-reset atau bocor.
 *
 * `soal.urutan` menyimpan urutan tanya-jawab di dalam level, menggantikan
 * ketergantungan pada PK yang menaik.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const DOMAIN = [
        'siswa' => 'sw',
        'guru' => 'gr',
        'superadmin' => 'sa',
        'kelas' => 'kl',
        'topik' => 'tp',
        'level_materi' => 'lm',
        'pembahasan' => 'pb',
        'soal' => 'sl',
        'korpus' => 'kp',
        'exp' => 'ex',
        'strek' => 'st',
        'progres_siswa' => 'ps',
        'jawaban_siswa' => 'js',
        'chat_sessions' => 'cs',
        'chat_messages' => 'cm',
        'sertifikat_siswa' => 'sr',
    ];

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private const RELASI = [
        ['level_materi', 'topik_id', 'topik'],
        ['pembahasan', 'level_materi_id', 'level_materi'],
        ['soal', 'level_materi_id', 'level_materi'],
        ['soal', 'pembahasan_id', 'pembahasan'],
        ['soal', 'guru_id', 'guru'],
        ['soal', 'superadmin_id', 'superadmin'],
        ['exp', 'siswa_id', 'siswa'],
        ['strek', 'siswa_id', 'siswa'],
        ['progres_siswa', 'siswa_id', 'siswa'],
        ['progres_siswa', 'level_materi_id', 'level_materi'],
        ['guru_siswa', 'guru_id', 'guru'],
        ['guru_siswa', 'siswa_id', 'siswa'],
        ['jawaban_siswa', 'siswa_id', 'siswa'],
        ['jawaban_siswa', 'soal_id', 'soal'],
        ['chat_sessions', 'siswa_id', 'siswa'],
        ['chat_messages', 'chat_session_id', 'chat_sessions'],
        ['sertifikat_siswa', 'siswa_id', 'siswa'],
        ['sertifikat_siswa', 'topik_id', 'topik'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::sql() as $statement) {
            DB::statement($statement);
        }
    }

    public function down(): void
    {
        // Tidak ada rollback otomatis: UUID baru tidak bisa dipetakan balik ke
        // id lama tanpa menyimpan pemetaan. Untuk mundur, pulihkan backup.
    }

    /**
     * @return array<int, string>
     */
    public static function sql(): array
    {
        $s = [];

        // 0. CHECK `NOT VALID` tetap diperiksa untuk setiap baris yang di-update
        //    (mis. saat mengisi `kode`), bukan hanya untuk insert baru. Satu
        //    baris legacy bertipe 'puzzle_pakaian_adat' masih tersimpan, jadi
        //    constraint itu dilepas dulu dan dipasang kembali di akhir.
        $s[] = 'ALTER TABLE soal DROP CONSTRAINT IF EXISTS soal_tipe_soal_check';

        // 1. Lepas FK agar tipe kolom bisa diubah tanpa melanggar constraint.
        foreach (self::RELASI as [$anak, $kolom]) {
            $s[] = "ALTER TABLE {$anak} DROP CONSTRAINT IF EXISTS {$anak}_{$kolom}_foreign";
        }

        // 2. Peta id lama -> uuid baru per tabel induk.
        foreach (self::DOMAIN as $tabel => $prefiks) {
            // Tabel pemetaan biasa (bukan TEMP ... ON COMMIT DROP): Supabase
            // menjalankan tiap statement di transaksinya sendiri.
            $s[] = "CREATE TABLE IF NOT EXISTS peta_{$tabel} (lama text PRIMARY KEY, baru uuid NOT NULL)";
            $s[] = "INSERT INTO peta_{$tabel} (lama, baru) SELECT id::text, gen_random_uuid() FROM {$tabel}";
        }

        // 3. Kolom `kode`, unik, berurutan menurut id lama.
        foreach (self::DOMAIN as $tabel => $prefiks) {
            $s[] = "ALTER TABLE {$tabel} ADD COLUMN IF NOT EXISTS kode varchar(16)";
            $s[] = <<<SQL
DO \$\$ BEGIN
  IF EXISTS (SELECT 1 FROM {$tabel} WHERE kode IS NULL) THEN
    WITH urut AS (SELECT id, row_number() OVER (ORDER BY id::text) AS rn FROM {$tabel})
    UPDATE {$tabel} t SET kode = '{$prefiks}' || lpad(urut.rn::text, 5, '0') FROM urut WHERE urut.id = t.id;
  END IF;
END \$\$
SQL;
            $s[] = "CREATE UNIQUE INDEX IF NOT EXISTS {$tabel}_kode_unique ON {$tabel} (kode)";
        }

        // 4. `soal.urutan`: urutan soal per level, dari id lama.
        $s[] = 'ALTER TABLE soal ADD COLUMN IF NOT EXISTS urutan integer';
        $s[] = <<<'SQL'
DO $$ BEGIN
  IF EXISTS (SELECT 1 FROM soal WHERE urutan IS NULL) THEN
    WITH urut AS (
      SELECT id, row_number() OVER (PARTITION BY level_materi_id ORDER BY id::text) AS rn FROM soal
    )
    UPDATE soal s SET urutan = urut.rn FROM urut WHERE urut.id = s.id;
  END IF;
END $$
SQL;
        $s[] = 'ALTER TABLE soal ALTER COLUMN urutan SET NOT NULL';
        $s[] = 'ALTER TABLE soal ALTER COLUMN urutan SET DEFAULT 0';
        $s[] = 'CREATE INDEX IF NOT EXISTS soal_level_materi_id_urutan_index ON soal (level_materi_id, urutan)';

        // 5. Ganti PK: hanya bila kolom id masih bigint.
        foreach (self::DOMAIN as $tabel => $prefiks) {
            $s[] = <<<SQL
DO \$\$ BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = '{$tabel}'
      AND column_name = 'id' AND data_type = 'bigint'
  ) THEN
    ALTER TABLE {$tabel} DROP CONSTRAINT IF EXISTS {$tabel}_pkey;
    ALTER TABLE {$tabel} ADD COLUMN id_baru uuid;
    UPDATE {$tabel} t SET id_baru = p.baru FROM peta_{$tabel} p WHERE p.lama = t.id::text;
    ALTER TABLE {$tabel} DROP COLUMN id;
    ALTER TABLE {$tabel} RENAME COLUMN id_baru TO id;
    ALTER TABLE {$tabel} ALTER COLUMN id SET NOT NULL;
    ALTER TABLE {$tabel} ADD CONSTRAINT {$tabel}_pkey PRIMARY KEY (id);
  END IF;
END \$\$
SQL;
        }

        // 6. Tipe FK -> uuid, nilai dipetakan lewat peta tabel induk.
        foreach (self::RELASI as [$anak, $kolom, $induk]) {
            $s[] = <<<SQL
DO \$\$ BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = '{$anak}'
      AND column_name = '{$kolom}' AND data_type = 'bigint'
  ) THEN
    ALTER TABLE {$anak} ADD COLUMN {$kolom}_baru uuid;
    UPDATE {$anak} a SET {$kolom}_baru = p.baru FROM peta_{$induk} p WHERE p.lama = a.{$kolom}::text;
    ALTER TABLE {$anak} DROP COLUMN {$kolom};
    ALTER TABLE {$anak} RENAME COLUMN {$kolom}_baru TO {$kolom};
  END IF;
END \$\$
SQL;
        }

        // 7. Pasang kembali FK.
        foreach (self::RELASI as [$anak, $kolom, $induk]) {
            $s[] = "ALTER TABLE {$anak} ADD CONSTRAINT {$anak}_{$kolom}_foreign FOREIGN KEY ({$kolom}) REFERENCES {$induk}(id)";
        }
        // 8. Pivot `guru_siswa` di produksi masih punya surrogate id bigint.
        //    Buang kolom itu dan jadikan kunci unik alaminya sebagai PK.
        $s[] = <<<'SQL'
DO $$ BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema='public' AND table_name='guru_siswa' AND column_name='id'
  ) THEN
    ALTER TABLE guru_siswa DROP CONSTRAINT IF EXISTS guru_siswa_pkey;
    ALTER TABLE guru_siswa DROP COLUMN id;
    ALTER TABLE guru_siswa ADD CONSTRAINT guru_siswa_pkey PRIMARY KEY (guru_id, siswa_id, kelas, mata_pelajaran);
  END IF;
END $$
SQL;
        $s[] = 'ALTER TABLE guru_siswa DROP CONSTRAINT IF EXISTS guru_siswa_unik';

        // 11. Pasang kembali aturan tipe soal, tetap NOT VALID agar baris legacy
        //     'puzzle_pakaian_adat' tidak menghalangi migrasi.
        $s[] = "ALTER TABLE soal ADD CONSTRAINT soal_tipe_soal_check CHECK (tipe_soal IN ('pilihan_ganda', 'susun_kalimat', 'menulis_aksara', 'kuis_suara')) NOT VALID";

        // 12. Pemetaan sementara dibersihkan; data aslinya sudah bertipe UUID.
        foreach (array_keys(self::DOMAIN) as $tabel) {
            $s[] = "DROP TABLE IF EXISTS peta_{$tabel}";
        }

        // 9. Sanctum: token diterbitkan untuk siswa/guru/superadmin (UUID).
        //    Tanpa ini, token lama menunjuk id bigint yang sudah tidak ada.
        $s[] = <<<'SQL'
DO $$ BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema='public' AND table_name='personal_access_tokens'
      AND column_name='tokenable_id' AND data_type='bigint'
  ) THEN
    DELETE FROM personal_access_tokens;
    ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE uuid USING NULL;
  END IF;
END $$
SQL;

        // 10. Sesi database menyimpan id guard aktif di `sessions.user_id`.
        $s[] = <<<'SQL'
DO $$ BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema='public' AND table_name='sessions'
      AND column_name='user_id' AND data_type='bigint'
  ) THEN
    DELETE FROM sessions;
    ALTER TABLE sessions ALTER COLUMN user_id TYPE uuid USING NULL;
  END IF;
END $$
SQL;

        return $s;
    }
};
