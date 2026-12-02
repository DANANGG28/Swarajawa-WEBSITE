<?php

namespace App\Models;

use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Snapshot sertifikat penyelesaian topik milik siswa.
 *
 * Satu siswa bisa memiliki beberapa versi (riwayat) per topik: hanya satu yang
 * `berlaku`, yaitu versi yang sidik soalnya cocok dengan susunan soal terkini.
 */
class SertifikatSiswa extends Model
{
    use PunyaKode;

    protected $table = 'sertifikat_siswa';

    protected function prefiksKode(): string
    {
        return 'sr';
    }

    protected $fillable = [
        'siswa_id',
        'topik_id',
        'nomor_sertifikat',
        'kode_verifikasi',
        'sidik_soal',
        'berlaku',
        'nama_siswa_snapshot',
        'nis_snapshot',
        'kelas_snapshot',
        'nama_topik_snapshot',
        'urutan_topik_snapshot',
        'total_unit_snapshot',
        'total_soal_snapshot',
        'rata_skor_snapshot',
        'diterbitkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'berlaku' => 'boolean',
            'urutan_topik_snapshot' => 'integer',
            'total_unit_snapshot' => 'integer',
            'total_soal_snapshot' => 'integer',
            'rata_skor_snapshot' => 'integer',
            'diterbitkan_pada' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(Topik::class, 'topik_id');
    }

    /**
     * Nama file PDF unduhan yang unik per topik dan nomor sertifikat.
     */
    public function downloadFilename(): string
    {
        $topikSlug = Str::slug($this->nama_topik_snapshot ?: 'topik') ?: 'topik';
        $nomorAman = preg_replace('/[^A-Za-z0-9\-]+/', '-', $this->nomor_sertifikat) ?: 'sertifikat';

        return sprintf('Sertifikat-%s-%s.pdf', $nomorAman, $topikSlug);
    }

    /**
     * Representasi JSON standar untuk endpoint REST API (Flutter & Web).
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'topik_id' => $this->topik_id,
            'nomor_sertifikat' => $this->nomor_sertifikat,
            'kode_verifikasi' => $this->kode_verifikasi,
            'nama_siswa' => $this->nama_siswa_snapshot,
            'nis' => $this->nis_snapshot,
            'kelas' => $this->kelas_snapshot,
            'nama_topik' => $this->nama_topik_snapshot,
            'urutan_topik' => (int) $this->urutan_topik_snapshot,
            'total_unit' => (int) $this->total_unit_snapshot,
            'total_soal' => (int) $this->total_soal_snapshot,
            'rata_skor' => (int) $this->rata_skor_snapshot,
            'berlaku' => (bool) $this->berlaku,
            'diterbitkan_pada' => $this->diterbitkan_pada?->toIso8601String(),
            'penerbit' => 'SINAU APP',
            'download_url' => url("/api/topik/{$this->topik_id}/sertifikat/download"),
        ];
    }
}
