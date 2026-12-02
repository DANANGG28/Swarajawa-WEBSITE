<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memulihkan aksi `ON DELETE` pada foreign key yang hilang.
 *
 * Migrasi UUID (2026_12_02_000002) melepas seluruh FK lalu memasangnya kembali
 * tanpa `ON DELETE`, sehingga `cascadeOnDelete()`/`nullOnDelete()` dari migrasi
 * `create_*` tidak berlaku lagi. Akibatnya operasi yang dulu aman menjadi
 * pelanggaran FK, misalnya:
 *
 * - menghapus pembahasan padahal masih ada soal yang menunjuk ke sana
 *   (seharusnya `pembahasan_id` soal di-set NULL),
 * - menghapus sesi chat padahal masih ada pesan di dalamnya
 *   (seharusnya pesan ikut terhapus).
 *
 * Migrasi ini hanya menyentuh PostgreSQL. SQLite pada tes lokal masih memakai
 * skema `create_*` asli yang aksinya sudah benar.
 */
return new class extends Migration
{
    /**
     * [tabel anak, kolom, tabel induk, aksi ON DELETE].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private const RELASI = [
        ['level_materi', 'topik_id', 'topik', 'SET NULL'],
        ['pembahasan', 'level_materi_id', 'level_materi', 'CASCADE'],
        ['soal', 'level_materi_id', 'level_materi', 'CASCADE'],
        ['soal', 'pembahasan_id', 'pembahasan', 'SET NULL'],
        ['soal', 'guru_id', 'guru', 'SET NULL'],
        ['soal', 'superadmin_id', 'superadmin', 'SET NULL'],
        ['exp', 'siswa_id', 'siswa', 'CASCADE'],
        ['strek', 'siswa_id', 'siswa', 'CASCADE'],
        ['progres_siswa', 'siswa_id', 'siswa', 'CASCADE'],
        ['progres_siswa', 'level_materi_id', 'level_materi', 'CASCADE'],
        ['guru_siswa', 'guru_id', 'guru', 'CASCADE'],
        ['guru_siswa', 'siswa_id', 'siswa', 'CASCADE'],
        ['jawaban_siswa', 'siswa_id', 'siswa', 'CASCADE'],
        ['jawaban_siswa', 'soal_id', 'soal', 'CASCADE'],
        ['chat_sessions', 'siswa_id', 'siswa', 'CASCADE'],
        ['chat_messages', 'chat_session_id', 'chat_sessions', 'CASCADE'],
        ['sertifikat_siswa', 'siswa_id', 'siswa', 'CASCADE'],
        ['sertifikat_siswa', 'topik_id', 'topik', 'CASCADE'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::RELASI as [$anak, $kolom, $induk, $aksi]) {
            DB::statement("ALTER TABLE {$anak} DROP CONSTRAINT IF EXISTS {$anak}_{$kolom}_foreign");
            DB::statement(
                "ALTER TABLE {$anak} ADD CONSTRAINT {$anak}_{$kolom}_foreign "
                ."FOREIGN KEY ({$kolom}) REFERENCES {$induk}(id) ON DELETE {$aksi}"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Kembali ke bentuk yang dipasang migrasi UUID: tanpa aksi ON DELETE.
        foreach (self::RELASI as [$anak, $kolom, $induk]) {
            DB::statement("ALTER TABLE {$anak} DROP CONSTRAINT IF EXISTS {$anak}_{$kolom}_foreign");
            DB::statement(
                "ALTER TABLE {$anak} ADD CONSTRAINT {$anak}_{$kolom}_foreign "
                ."FOREIGN KEY ({$kolom}) REFERENCES {$induk}(id)"
            );
        }
    }
};
