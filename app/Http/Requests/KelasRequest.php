<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use App\Rules\UniqueCaseInsensitive;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Satu-satunya definisi aturan form kelas, dipakai halaman superadmin (web)
 * dan endpoint API superadmin.
 */
class KelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nama' => Kelas::normalizeNama($this->input('nama'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kelas = $this->route('kelas');
        $ignoreId = $kelas instanceof Kelas ? $kelas->id : null;

        return [
            'nama' => [
                'required',
                'string',
                'max:5',
                'regex:'.Kelas::NAMA_PATTERN,
                new UniqueCaseInsensitive('kelas', 'nama', ignoreId: $ignoreId, customMessage: 'Nama kelas sudah terdaftar.'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.regex' => 'Nama kelas harus seperti 10A: 1-2 angka lalu 1-3 huruf kapital.',
            'nama.max' => 'Nama kelas maksimal 5 karakter, misalnya 12ABC.',
        ];
    }
}
