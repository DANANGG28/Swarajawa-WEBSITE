<?php

namespace App\Models;

use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembahasan extends Model
{
    use PunyaKode;

    protected $table = 'pembahasan';

    protected function prefiksKode(): string
    {
        return 'pb';
    }

    protected $fillable = [
        'level_materi_id',
        'nama',
        'deskripsi',
        'urutan',
    ];

    public function levelMateri(): BelongsTo
    {
        return $this->belongsTo(LevelMateri::class, 'level_materi_id');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'pembahasan_id');
    }
}
