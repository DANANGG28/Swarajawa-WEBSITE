<?php

namespace App\Models;

use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topik extends Model
{
    use PunyaKode;

    protected $table = 'topik';

    protected function prefiksKode(): string
    {
        return 'tp';
    }

    protected $fillable = [
        'nama',
        'deskripsi',
        'urutan',
    ];

    /**
     * Unit (level_materi) yang tergabung dalam topik ini.
     */
    public function units(): HasMany
    {
        return $this->hasMany(LevelMateri::class, 'topik_id')->orderBy('urutan');
    }

    public function levelMateri(): HasMany
    {
        return $this->units();
    }

    public function sertifikat(): HasMany
    {
        return $this->hasMany(SertifikatSiswa::class, 'topik_id');
    }
}
