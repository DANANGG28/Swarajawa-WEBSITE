<?php

namespace App\Models;

use Database\Factories\LevelMateriFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LevelMateri extends Model
{
    /** @use HasFactory<LevelMateriFactory> */
    use PunyaKode, HasFactory;

    protected $table = 'level_materi';

    protected function prefiksKode(): string
    {
        return 'lm';
    }

    protected $fillable = [
        'topik_id',
        'nama_materi',
        'deskripsi',
        'reward_exp',
        'urutan',
    ];

    public function topik(): BelongsTo
    {
        return $this->belongsTo(Topik::class, 'topik_id');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'level_materi_id');
    }

    public function pembahasan(): HasMany
    {
        return $this->hasMany(Pembahasan::class, 'level_materi_id');
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'progres_siswa', 'level_materi_id', 'siswa_id')
            ->withPivot(['status', 'tanggal_selesai'])
            ->withTimestamps();
    }
}
