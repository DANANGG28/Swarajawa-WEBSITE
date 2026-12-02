<?php

namespace App\Models\Concerns;

use App\Support\KodeRecord;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Primary key UUIDv7 + kolom `kode` berprefiks (`gr001`).
 *
 * UUIDv7 tetap menaik menurut waktu, sehingga `orderBy('id')` dan perbandingan
 * `where('id','>')` pada record yang id-nya dibuat berurutan tetap bermakna.
 * `kode` hanya label tampilan; ia tidak pernah dipakai sebagai kunci relasi.
 */
trait PunyaKode
{
    use HasUuids;

    /**
     * Prefiks kode per model. Wajib diisi oleh model yang memakai trait ini.
     */
    abstract protected function prefiksKode(): string;

    protected static function bootPunyaKode(): void
    {
        static::creating(function ($model): void {
            if ($model->kode === null || $model->kode === '') {
                $model->kode = KodeRecord::unik($model::class, 'kode', $model->prefiksKode());
            }
        });
    }
}
