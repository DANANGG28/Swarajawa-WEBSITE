<?php

namespace App\Rules;

use App\Models\Kelas;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Kelas siswa hanya boleh diisi nama yang terdaftar di tabel `kelas`
 * (dikelola superadmin). Kosong selalu boleh karena akun Google dibuat
 * tanpa kelas dan dilengkapi lewat halaman profil.
 */
class KelasTerdaftar implements ValidationRule
{
    public function __construct(protected ?string $customMessage = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $exists = Kelas::query()
            ->where('nama', Kelas::normalizeNama((string) $value))
            ->exists();

        if (! $exists) {
            $fail($this->customMessage ?? 'Kelas yang dipilih tidak terdaftar.');
        }
    }
}
