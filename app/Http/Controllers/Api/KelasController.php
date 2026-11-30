<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KelasRequest;
use App\Models\Kelas;
use Illuminate\Http\JsonResponse;

class KelasController extends Controller
{
    /**
     * Daftar kelas untuk dropdown pilihan siswa.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Kelas::query()->terurut()->get(['id', 'nama']),
        ]);
    }

    public function store(KelasRequest $request): JsonResponse
    {
        $kelas = Kelas::create($request->validated());

        return response()->json([
            'message' => 'Kelas berhasil dibuat.',
            'data' => $kelas,
        ], 201);
    }

    public function update(KelasRequest $request, Kelas $kelas): JsonResponse
    {
        $namaBaru = $request->validated()['nama'];

        if ($namaBaru !== $kelas->nama) {
            $kelas->gantiNama($namaBaru);
        }

        return response()->json([
            'message' => 'Kelas berhasil diperbarui.',
            'data' => $kelas->fresh(),
        ]);
    }

    public function destroy(Kelas $kelas): JsonResponse
    {
        if ($kelas->dipakai()) {
            return response()->json([
                'message' => 'Kelas masih dipakai siswa atau guru. Pindahkan mereka ke kelas lain sebelum menghapus.',
            ], 422);
        }

        $kelas->delete();

        return response()->json(['message' => 'Kelas berhasil dihapus.']);
    }
}
