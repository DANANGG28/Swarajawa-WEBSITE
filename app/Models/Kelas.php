<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Kelas extends Model
{
    use PunyaKode;

    /**
     * Satu-satunya bentuk nama kelas yang sah: tingkat 1-2 digit lalu
     * maksimal 3 huruf rombel, mis. 7A, 10B, 12AB.
     */
    public const NAMA_PATTERN = '/^[0-9]{1,2}[A-Z]{1,3}$/';

    protected $table = 'kelas';

    protected function prefiksKode(): string
    {
        return 'kl';
    }

    protected $fillable = [
        'nama',
    ];

    public static function normalizeNama(?string $nama): string
    {
        return mb_strtoupper(trim((string) $nama));
    }

    /**
     * @return array<int, string>
     */
    public static function daftarNama(): array
    {
        return self::query()->terurut()->pluck('nama')->all();
    }

    /**
     * Urutan alami untuk dropdown: 7A, 7B, 8A, 10A (bukan 10A, 7A, 8A).
     */
    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderByRaw('LENGTH(nama)')->orderBy('nama');
    }

    /**
     * Siswa yang memakai nama kelas ini (kolom `siswa.kelas` menyimpan nama).
     */
    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas', 'nama');
    }

    /**
     * Siswa dan relasi guru–siswa menyimpan nama kelas, bukan id, sehingga
     * rename harus ikut memperbarui keduanya.
     */
    public function dipakai(): bool
    {
        return $this->siswa()->exists()
            || DB::table('guru_siswa')->where('kelas', $this->nama)->exists();
    }

    public function gantiNama(string $namaBaru): void
    {
        $namaLama = $this->nama;

        DB::transaction(function () use ($namaLama, $namaBaru): void {
            DB::table('siswa')->where('kelas', $namaLama)->update(['kelas' => $namaBaru]);
            DB::table('guru_siswa')->where('kelas', $namaLama)->update(['kelas' => $namaBaru]);

            $this->update(['nama' => $namaBaru]);
        });
    }
}
