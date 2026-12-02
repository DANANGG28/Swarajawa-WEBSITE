<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Rules\KelasTerdaftar;
use App\Rules\UniqueCaseInsensitive;
use App\Rules\UniquePhoneNumber;
use App\Rules\UniqueUserEmail;
use App\Services\ProgresService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiswaController extends Controller
{
    public function __construct(private readonly ProgresService $progres) {}

    /**
     * Manajemen akun siswa oleh superadmin (FR-18).
     */
    public function index(Request $request)
    {
        $request->validate([
            'kelas' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Siswa::query()->with(['exp', 'strek']);

        if ($request->filled('kelas')) {
            $query->where('kelas', Kelas::normalizeNama($request->query('kelas')));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('nama_lengkap', 'like', $term)->orWhere('nis', 'like', $term));
        }

        return response()->json($query->latest()->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:4', 'max:10', 'unique:siswa,nis'],
            'nama_lengkap' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z\s]+$/', new UniqueCaseInsensitive('siswa', 'nama_lengkap', customMessage: 'Nama lengkap sudah terdaftar.')],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'kelas' => ['nullable', 'string', 'max:20', new KelasTerdaftar],
            'no_telpon' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:13', new UniquePhoneNumber],
            'email' => ['required', 'email', 'max:255', new UniqueUserEmail],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $siswa = DB::transaction(function () use ($data) {
            $siswa = Siswa::create($data);
            $siswa->exp()->create(['total_exp' => 0]);
            $siswa->strek()->create(['current_streak' => 0, 'highest_streak' => 0]);
            $this->progres->initialize($siswa);

            return $siswa;
        });

        return response()->json(['message' => 'Akun siswa berhasil dibuat.', 'data' => $siswa], 201);
    }

    public function show(Siswa $siswa): JsonResponse
    {
        return response()->json([
            'data' => $siswa->load(['exp', 'strek', 'progres.levelMateri']),
        ]);
    }

    public function update(Request $request, Siswa $siswa): JsonResponse
    {
        $data = $request->validate([
            'nis' => ['sometimes', 'string', 'regex:/^[0-9]+$/', 'min:4', 'max:10', 'unique:siswa,nis,'.$siswa->id],
            'nama_lengkap' => ['sometimes', 'string', 'max:255', 'regex:/^[a-zA-Z\s]+$/', new UniqueCaseInsensitive('siswa', 'nama_lengkap', ignoreId: $siswa->id, customMessage: 'Nama lengkap sudah terdaftar.')],
            'jenis_kelamin' => ['sometimes', 'in:L,P'],
            'kelas' => ['nullable', 'string', 'max:20', new KelasTerdaftar],
            'no_telpon' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:13', new UniquePhoneNumber('siswa', $siswa->id)],
            'email' => ['sometimes', 'email', 'max:255', new UniqueUserEmail('siswa', $siswa->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $siswa->update($data);

        return response()->json(['message' => 'Akun siswa berhasil diperbarui.', 'data' => $siswa->fresh()]);
    }

    public function destroy(Siswa $siswa): JsonResponse
    {
        $siswa->delete();

        return response()->json(['message' => 'Akun siswa berhasil dihapus.']);
    }
}
