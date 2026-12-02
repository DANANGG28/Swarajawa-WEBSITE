<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanSiswa extends Model
{
    use PunyaKode, HasFactory;

    protected $table = 'jawaban_siswa';

    protected function prefiksKode(): string
    {
        return 'js';
    }

    protected $fillable = [
        'siswa_id',
        'soal_id',
        'skor_tertinggi',
        'exp_diberikan',
        'jumlah_percobaan',
    ];

    protected function casts(): array
    {
        return [
            'skor_tertinggi' => 'integer',
            'exp_diberikan' => 'integer',
            'jumlah_percobaan' => 'integer',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
