<?php

namespace App\Models;

use Database\Factories\SoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    /** @use HasFactory<SoalFactory> */
    use HasFactory;

    protected $table = 'soal';

    public const TIPE_PILIHAN_GANDA = 'pilihan_ganda';

    public const TIPE_SUSUN_KALIMAT = 'susun_kalimat';

    public const TIPE_PENCOCOKAN_ARTI = 'pencocokan_arti';

    public const TIPE_PUZZLE_PAKAIAN_ADAT = 'puzzle_pakaian_adat';

    public const TIPE_MENULIS_AKSARA = 'menulis_aksara';

    public const TIPE_KUIS_SUARA = 'kuis_suara';

    /**
     * Daftar tipe soal aktif pada form dan filter manajemen soal.
     *
     * @return array<string, string>
     */
    public static function tipeList(): array
    {
        return [
            self::TIPE_PILIHAN_GANDA => 'Pilihan Ganda',
            self::TIPE_SUSUN_KALIMAT => 'Susun Kalimat',
            self::TIPE_MENULIS_AKSARA => 'Menulis Aksara (Tracing)',
            self::TIPE_KUIS_SUARA => 'Kuis Suara (TTS/STT)',
        ];
    }

    protected $fillable = [
        'level_materi_id',
        'pembahasan_id',
        'tipe_soal',
        'pertanyaan',
        'soal_latin',
        'soal_aksara',
        'opsi_jawaban',
        'kunci_jawaban',
        'media_audio_url',
        'media_gambar_url',
        'bobot_exp',
        'guru_id',
        'superadmin_id',
    ];

    protected function casts(): array
    {
        return [
            'opsi_jawaban' => 'array',
            'kunci_jawaban' => 'array',
            'bobot_exp' => 'integer',
        ];
    }

    public function levelMateri(): BelongsTo
    {
        return $this->belongsTo(LevelMateri::class, 'level_materi_id');
    }

    public function pembahasan(): BelongsTo
    {
        return $this->belongsTo(Pembahasan::class, 'pembahasan_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function superadmin(): BelongsTo
    {
        return $this->belongsTo(Superadmin::class, 'superadmin_id');
    }

    public function getPembuatAttribute(): ?string
    {
        return $this->guru?->nama_lengkap ?? $this->superadmin?->nama_lengkap;
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanSiswa::class, 'soal_id');
    }
}
