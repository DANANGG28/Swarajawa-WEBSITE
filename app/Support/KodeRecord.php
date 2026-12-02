<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Kode tampilan berprefiks untuk sebuah record: `gr001`, `sl045`, `sw017`.
 *
 * Kode bukan primary key — PK tetap UUIDv7. Kode diturunkan dari tanggal
 * pembuatan (hari sejak 2025-01-01, minimum 3 digit) dan dinaikkan bila sudah
 * dipakai, sehingga:
 *
 * - tidak butuh tabel counter yang bisa di-reset atau ikut terhapus;
 * - tidak bisa dihitung mundur dari jumlah baris;
 * - tetap pendek dan terbaca (`gr700`), bukan 8 digit.
 *
 * Konsekuensi yang disengaja: nomor bisa melompat antar-hari. Kode adalah
 * label stabil untuk dibaca manusia, bukan urutan ketat.
 */
class KodeRecord
{
    /**
     * Titik nol nomor: 2025-01-01T00:00:00Z. Tanpa titik nol bersama, kode
     * dari mesin dengan jam bergeser tidak akan pernah menurun.
     */
    private const EPOCH_HARI = 20089; // Hari Unix untuk 2025-01-01.

    private const LEBAR_MIN = 3;

    /**
     * Nomor dasar untuk `$timestampMs` (default: sekarang).
     */
    public static function nomor(?int $timestampMs = null): int
    {
        $ms = $timestampMs ?? (int) floor(microtime(true) * 1000);
        $hari = intdiv($ms, 86_400_000) - self::EPOCH_HARI;

        return max(1, $hari);
    }

    /**
     * Kode lengkap tanpa cek keunikan; `$timestampMs` dipakai untuk pengujian.
     */
    public static function buat(string $prefiks, ?int $timestampMs = null): string
    {
        return $prefiks.str_pad((string) self::nomor($timestampMs), self::LEBAR_MIN, '0', STR_PAD_LEFT);
    }

    /**
     * Kode unik untuk `$kolom` pada `$model`. Nomor dinaikkan satu per satu
     * sampai tidak bentrok; pada pemakaian normal (beberapa record per hari)
     * ini selesai dalam satu-dua percobaan.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    public static function unik(string $model, string $kolom, string $prefiks): string
    {
        $nomor = self::nomor();

        // Batas atas longgar: cukup untuk ribuan record pada hari yang sama.
        for ($i = 0; $i < 10_000; $i++) {
            $kode = $prefiks.str_pad((string) ($nomor + $i), self::LEBAR_MIN, '0', STR_PAD_LEFT);

            if (! $model::query()->where($kolom, $kode)->exists()) {
                return $kode;
            }
        }

        // Praktis tidak tercapai; jatuh ke UUID agar tidak pernah menghasilkan
        // kode ganda.
        return $prefiks.substr(self::uuid(), 0, 8);
    }

    public static function uuid(): string
    {
        return (string) Str::uuid7();
    }
}
