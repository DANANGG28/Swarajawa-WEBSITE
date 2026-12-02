<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyelaraskan lebar/enumerasi kolom Postgres dengan aturan `validate()` di
 * controller. Sebelumnya batas hanya hidup di PHP: Postgres menerima 255
 * karakter untuk `nis`, tetapi menolak URL media 300 karakter walau validasi
 * mengizinkan 2048. Setelah migrasi ini, aturan yang sama ditegakkan dua kali:
 * HTTP menolak lebih awal, DB menolak bila ada jalur yang melewatkan validasi.
 *
 * Pemetaan (kode -> kolom):
 *   siswa.nis                 min:4 max:10 digits  -> varchar(10) NULL
 *   siswa.kelas               max:20               -> varchar(20)
 *   siswa.no_telpon           min:9 max:13 digits  -> varchar(13)
 *   guru.nip                  min:8 max:20 digits  -> varchar(20)
 *   guru.no_telpon            min:9 max:13 digits  -> varchar(13)
 *   guru.status_pegawaian     in:4 nilai           -> varchar(20) + CHECK
 *   superadmin.no_telpon      min:9 max:13 digits  -> varchar(13)
 *   topik.deskripsi           max:2000             -> varchar(2000)
 *   level_materi.deskripsi    max:2000             -> varchar(2000)
 *   pembahasan.deskripsi      max:2000             -> varchar(2000)
 *   soal.pertanyaan           max:5000             -> varchar(5000)
 *   soal.soal_latin           max:500              -> varchar(500)
 *   soal.soal_aksara          max:1000             -> varchar(1000)
 *   soal.media_*_url          max:2048             -> varchar(2048)  (dilebarkan)
 *   soal.tipe_soal            4 tipe aktif         -> varchar(20) + CHECK NOT VALID
 *   soal.bobot_exp            0..1000              -> CHECK
 *   level_materi.reward_exp   0..100000            -> CHECK
 *   *.urutan                  min:0                -> CHECK
 *   progres_siswa.status      3 nilai              -> varchar(10) + CHECK
 *   guru_siswa.kelas/mapel    mengikuti siswa     -> varchar(20)/varchar(100)
 *
 * `siswa.nis` menjadi NULL-able karena akun Google tidak punya NIS: dulu
 * nilainya dikarang "G"+tanggal+acak, sekarang dibiarkan kosong dan gerbang
 * Siswa::profilBelumLengkap() yang memaksa siswa melengkapinya. Baris lama
 * berawalan 'G' (placeholder) diubah menjadi NULL; nilai lain yang tidak sah
 * menggagalkan migrasi alih-alih dipotong diam-diam.
 *
 * Aturan `soal.tipe_soal` dipasang NOT VALID: satu baris lama bertipe
 * 'puzzle_pakaian_adat' masih tersimpan dan tidak boleh dihapus oleh migrasi.
 * Baris baru tetap wajib salah satu dari empat tipe aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite tidak menegakkan varchar(N) maupun CHECK bersyarat, jadi di
        // sana hanya nullability yang diselaraskan (akun Google tidak punya
        // NIS). Di Postgres seluruh DDL dijalankan berurutan lewat sql()
        // supaya DROP NOT NULL dan pengosongan placeholder mendahului
        // penyempitan kolom.
        if (DB::getDriverName() !== 'pgsql') {
            Schema::table('siswa', function (Blueprint $table): void {
                $table->string('nis', 10)->nullable()->change();
            });

            return;
        }

        foreach (self::sql() as $statement) {
            DB::statement($statement);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::sqlDown() as $statement) {
            DB::statement($statement);
        }
    }

    /**
     * Satu-satunya definisi DDL. `up()` dan penerapan manual ke Supabase
     * memakai daftar yang sama supaya keduanya tidak bisa menyimpang.
     *
     * @return array<int, string>
     */
    public static function sql(): array
    {
        $batas = <<<'SQL'
            SELECT * FROM (VALUES
                ('siswa',              'nis',               10),
                ('siswa',              'kelas',             20),
                ('siswa',              'no_telpon',         13),
                ('guru',               'nip',               20),
                ('guru',               'no_telpon',         13),
                ('guru',               'status_pegawaian',  20),
                ('superadmin',         'no_telpon',         13),
                ('topik',              'deskripsi',       2000),
                ('level_materi',       'deskripsi',       2000),
                ('pembahasan',         'deskripsi',       2000),
                ('soal',               'pertanyaan',      5000),
                ('soal',               'soal_latin',       500),
                ('soal',               'soal_aksara',     1000),
                ('soal',               'tipe_soal',         20),
                ('progres_siswa',      'status',           10),
                ('guru_siswa',         'kelas',            20),
                ('guru_siswa',         'mata_pelajaran',  100)
            ) AS t(tabel, kolom, batas)
            SQL;

        return [
            // NIS kosong = profil belum lengkap, bukan galat. Harus dikerjakan
            // sebelum placeholder lama dikosongkan di bawah.
            'ALTER TABLE siswa ALTER COLUMN nis DROP NOT NULL',

            // Akun Google lama menyimpan NIS karangan "G...". Itu placeholder
            // yang aplikasi sendiri tandai belum lengkap, jadi dikosongkan.
            // Pola lain yang tidak sah sengaja tidak disentuh: preflight di
            // bawah akan menggagalkan migrasi supaya tidak ada pemotongan diam-diam.
            "UPDATE siswa SET nis = NULL WHERE nis IS NOT NULL AND nis ~ '^G' AND nis !~ '^G[0-9]+$'",

            str_replace('/* batas */', $batas, <<<'SQL'
                DO $$
                DECLARE
                    batas record;
                    jumlah bigint;
                    terpanjang integer;
                BEGIN
                    FOR batas IN /* batas */ LOOP
                        EXECUTE format(
                            'SELECT count(*), coalesce(max(char_length(%1$I)), 0) FROM %2$I WHERE char_length(%1$I) > %3$s',
                            batas.kolom, batas.tabel, batas.batas
                        ) INTO jumlah, terpanjang;

                        IF jumlah > 0 THEN
                            RAISE EXCEPTION
                                'Migrasi dihentikan: %.% punya % baris lebih dari % karakter (terpanjang %). Rapikan datanya lebih dulu.',
                                batas.tabel, batas.kolom, jumlah, batas.batas, terpanjang;
                        END IF;
                    END LOOP;
                END
                $$
                SQL),

            // Lebar kolom.
            'ALTER TABLE siswa ALTER COLUMN nis TYPE varchar(10)',
            'ALTER TABLE siswa ALTER COLUMN kelas TYPE varchar(20)',
            'ALTER TABLE siswa ALTER COLUMN no_telpon TYPE varchar(13)',
            'ALTER TABLE guru ALTER COLUMN nip TYPE varchar(20)',
            'ALTER TABLE guru ALTER COLUMN no_telpon TYPE varchar(13)',
            'ALTER TABLE guru ALTER COLUMN status_pegawaian TYPE varchar(20)',
            'ALTER TABLE superadmin ALTER COLUMN no_telpon TYPE varchar(13)',
            'ALTER TABLE topik ALTER COLUMN deskripsi TYPE varchar(2000)',
            'ALTER TABLE level_materi ALTER COLUMN deskripsi TYPE varchar(2000)',
            'ALTER TABLE pembahasan ALTER COLUMN deskripsi TYPE varchar(2000)',
            'ALTER TABLE soal ALTER COLUMN pertanyaan TYPE varchar(5000)',
            'ALTER TABLE soal ALTER COLUMN soal_latin TYPE varchar(500)',
            'ALTER TABLE soal ALTER COLUMN soal_aksara TYPE varchar(1000)',
            'ALTER TABLE soal ALTER COLUMN media_audio_url TYPE varchar(2048)',
            'ALTER TABLE soal ALTER COLUMN media_gambar_url TYPE varchar(2048)',
            'ALTER TABLE soal ALTER COLUMN tipe_soal TYPE varchar(20)',
            'ALTER TABLE progres_siswa ALTER COLUMN status TYPE varchar(10)',
            'ALTER TABLE guru_siswa ALTER COLUMN kelas TYPE varchar(20)',
            'ALTER TABLE guru_siswa ALTER COLUMN mata_pelajaran TYPE varchar(100)',

            // Enumerasi dan rentang yang ditegakkan kode lewat `in:`/`min:`/`max:`.
            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_nis_format_check',
            "ALTER TABLE siswa ADD CONSTRAINT siswa_nis_format_check CHECK (nis IS NULL OR nis ~ '^[0-9]{4,10}\$')",

            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_jenis_kelamin_check',
            "ALTER TABLE siswa ADD CONSTRAINT siswa_jenis_kelamin_check CHECK (jenis_kelamin IN ('L', 'P'))",

            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_no_telpon_format_check',
            "ALTER TABLE siswa ADD CONSTRAINT siswa_no_telpon_format_check CHECK (no_telpon IS NULL OR no_telpon ~ '^[0-9]{9,13}\$')",

            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_nip_format_check',
            "ALTER TABLE guru ADD CONSTRAINT guru_nip_format_check CHECK (nip ~ '^[0-9]{8,20}\$')",

            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_jenis_kelamin_check',
            "ALTER TABLE guru ADD CONSTRAINT guru_jenis_kelamin_check CHECK (jenis_kelamin IN ('L', 'P'))",

            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_no_telpon_format_check',
            "ALTER TABLE guru ADD CONSTRAINT guru_no_telpon_format_check CHECK (no_telpon IS NULL OR no_telpon ~ '^[0-9]{9,13}\$')",

            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_status_pegawaian_check',
            "ALTER TABLE guru ADD CONSTRAINT guru_status_pegawaian_check CHECK (status_pegawaian IS NULL OR status_pegawaian IN ('PKWTT', 'PKWT', 'PPPK', 'PNS'))",

            'ALTER TABLE superadmin DROP CONSTRAINT IF EXISTS superadmin_no_telpon_format_check',
            "ALTER TABLE superadmin ADD CONSTRAINT superadmin_no_telpon_format_check CHECK (no_telpon IS NULL OR no_telpon ~ '^[0-9]{9,13}\$')",

            'ALTER TABLE topik DROP CONSTRAINT IF EXISTS topik_urutan_check',
            'ALTER TABLE topik ADD CONSTRAINT topik_urutan_check CHECK (urutan >= 0)',

            'ALTER TABLE level_materi DROP CONSTRAINT IF EXISTS level_materi_reward_exp_check',
            'ALTER TABLE level_materi ADD CONSTRAINT level_materi_reward_exp_check CHECK (reward_exp >= 0 AND reward_exp <= 100000)',

            'ALTER TABLE level_materi DROP CONSTRAINT IF EXISTS level_materi_urutan_check',
            'ALTER TABLE level_materi ADD CONSTRAINT level_materi_urutan_check CHECK (urutan >= 0)',

            'ALTER TABLE pembahasan DROP CONSTRAINT IF EXISTS pembahasan_urutan_check',
            'ALTER TABLE pembahasan ADD CONSTRAINT pembahasan_urutan_check CHECK (urutan >= 0)',

            'ALTER TABLE soal DROP CONSTRAINT IF EXISTS soal_bobot_exp_check',
            'ALTER TABLE soal ADD CONSTRAINT soal_bobot_exp_check CHECK (bobot_exp >= 0 AND bobot_exp <= 1000)',

            // NOT VALID: baris 'puzzle_pakaian_adat' lama tetap ada, insert baru tidak.
            'ALTER TABLE soal DROP CONSTRAINT IF EXISTS soal_tipe_soal_check',
            "ALTER TABLE soal ADD CONSTRAINT soal_tipe_soal_check CHECK (tipe_soal IN ('pilihan_ganda', 'susun_kalimat', 'menulis_aksara', 'kuis_suara')) NOT VALID",

            'ALTER TABLE progres_siswa DROP CONSTRAINT IF EXISTS progres_siswa_status_check',
            "ALTER TABLE progres_siswa ADD CONSTRAINT progres_siswa_status_check CHECK (status IN ('terkunci', 'berjalan', 'selesai'))",
        ];
    }

    /**
     * Mengembalikan lebar kolom seperti sebelum migrasi. `siswa.nis` tetap
     * NULL-able: placeholder 'G...' sudah dikosongkan dan tidak bisa dipulihkan.
     *
     * @return array<int, string>
     */
    public static function sqlDown(): array
    {
        return [
            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_nis_format_check',
            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_jenis_kelamin_check',
            'ALTER TABLE siswa DROP CONSTRAINT IF EXISTS siswa_no_telpon_format_check',
            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_nip_format_check',
            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_jenis_kelamin_check',
            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_no_telpon_format_check',
            'ALTER TABLE guru DROP CONSTRAINT IF EXISTS guru_status_pegawaian_check',
            'ALTER TABLE superadmin DROP CONSTRAINT IF EXISTS superadmin_no_telpon_format_check',
            'ALTER TABLE topik DROP CONSTRAINT IF EXISTS topik_urutan_check',
            'ALTER TABLE level_materi DROP CONSTRAINT IF EXISTS level_materi_reward_exp_check',
            'ALTER TABLE level_materi DROP CONSTRAINT IF EXISTS level_materi_urutan_check',
            'ALTER TABLE pembahasan DROP CONSTRAINT IF EXISTS pembahasan_urutan_check',
            'ALTER TABLE soal DROP CONSTRAINT IF EXISTS soal_bobot_exp_check',
            'ALTER TABLE soal DROP CONSTRAINT IF EXISTS soal_tipe_soal_check',
            'ALTER TABLE progres_siswa DROP CONSTRAINT IF EXISTS progres_siswa_status_check',

            'ALTER TABLE siswa ALTER COLUMN nis TYPE varchar(255)',
            'ALTER TABLE siswa ALTER COLUMN kelas TYPE varchar(255)',
            'ALTER TABLE siswa ALTER COLUMN no_telpon TYPE varchar(255)',
            'ALTER TABLE guru ALTER COLUMN nip TYPE varchar(255)',
            'ALTER TABLE guru ALTER COLUMN no_telpon TYPE varchar(255)',
            'ALTER TABLE guru ALTER COLUMN status_pegawaian TYPE varchar(255)',
            'ALTER TABLE superadmin ALTER COLUMN no_telpon TYPE varchar(255)',
            'ALTER TABLE topik ALTER COLUMN deskripsi TYPE text',
            'ALTER TABLE level_materi ALTER COLUMN deskripsi TYPE text',
            'ALTER TABLE pembahasan ALTER COLUMN deskripsi TYPE text',
            'ALTER TABLE soal ALTER COLUMN pertanyaan TYPE text',
            'ALTER TABLE soal ALTER COLUMN soal_latin TYPE text',
            'ALTER TABLE soal ALTER COLUMN soal_aksara TYPE text',
            'ALTER TABLE soal ALTER COLUMN media_audio_url TYPE varchar(255)',
            'ALTER TABLE soal ALTER COLUMN media_gambar_url TYPE varchar(255)',
            'ALTER TABLE soal ALTER COLUMN tipe_soal TYPE varchar(255)',
            'ALTER TABLE progres_siswa ALTER COLUMN status TYPE varchar(255)',
            'ALTER TABLE guru_siswa ALTER COLUMN kelas TYPE varchar(255)',
            'ALTER TABLE guru_siswa ALTER COLUMN mata_pelajaran TYPE varchar(255)',
        ];
    }
};
