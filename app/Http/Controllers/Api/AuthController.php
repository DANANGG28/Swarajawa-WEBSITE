<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Rules\KelasTerdaftar;
use App\Rules\UniqueCaseInsensitive;
use App\Rules\UniquePhoneNumber;
use App\Rules\UniqueUserEmail;
use App\Services\GamificationService;
use App\Services\ProgresService;
use App\Support\AuthContext;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

#[Group('Auth', description: 'Endpoint masuk dan pendaftaran. Ambil token di sini lebih dulu: panggil `POST /api/auth/siswa/login` (atau `guru` / `superadmin`), salin nilai `token` dari respons, klik tombol Authorize di kanan atas, lalu tempel di kolom token. Tanpa token, endpoint bertanda peran menjawab 401 `Belum terautentikasi.`', weight: 1)]
class AuthController extends Controller
{
    public function __construct(
        private readonly ProgresService $progres,
        private readonly GamificationService $gamification,
    ) {}

    /**
     * Registrasi mandiri KHUSUS siswa (FR-1).
     *
     * Respons memuat `token` siap pakai; tidak perlu login terpisah. Salin nilainya lalu tempel di tombol Authorize.
     */
    public function registerSiswa(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nis' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:4', 'max:10'],
            'nama_lengkap' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z\s]+$/', new UniqueCaseInsensitive('siswa', 'nama_lengkap', customMessage: 'Nama lengkap sudah terdaftar.')],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'kelas' => ['nullable', 'string', 'max:20', new KelasTerdaftar],
            'no_telpon' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:9', 'max:13', new UniquePhoneNumber],
            'email' => ['required', 'email', 'max:255', new UniqueUserEmail],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // Siswa, exp, strek, dan progres harus lahir bersama: tanpa transaksi,
        // kegagalan di tengah meninggalkan akun tanpa progres yang membuat
        // registrasi ulang tertolak nama/email duplikat.
        $siswa = DB::transaction(function () use ($data) {
            $siswa = Siswa::create($data);

            $siswa->exp()->create(['total_exp' => 0]);
            $siswa->strek()->create(['current_streak' => 0, 'highest_streak' => 0]);
            $this->progres->initialize($siswa);

            return $siswa;
        });

        $token = $siswa->createToken('siswa-token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi siswa berhasil.',
            'role' => 'siswa',
            'user' => $siswa,
            'token' => $token,
        ], 201);
    }

    /**
     * Login terpadu tanpa memilih peran — peran dideteksi otomatis dari email.
     *
     * Kirim email & kata sandi, salin `token` dari respons, lalu tempel di tombol Authorize.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $found = AuthContext::findByEmail($data['email']);

        if (! $found || ! Hash::check($data['password'], $found['user']->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 422);
        }

        $token = $found['user']->createToken("{$found['role']}-token")->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'role' => $found['role'],
            'user' => $found['user'],
            'token' => $token,
        ]);
    }

    /**
     * Login siswa: tukar email & kata sandi dengan token akses.
     *
     * Token dari respons ini dipakai untuk endpoint bertanda peran siswa — salin nilainya, lalu tempel di tombol Authorize.
     */
    // Aturan validasi login berada di attemptRole(), di luar jangkauan inferensi Scramble,
    // jadi badan permintaan ketiga endpoint login ini didokumentasikan eksplisit.
    #[BodyParameter('email', description: 'Email akun terdaftar.', required: true, type: 'string', format: 'email')]
    #[BodyParameter('password', description: 'Kata sandi akun.', required: true, type: 'string')]
    public function loginSiswa(Request $request): JsonResponse
    {
        return $this->attemptRole($request, 'siswa');
    }

    /**
     * Login guru: tukar email & kata sandi dengan token akses.
     *
     * Token dari respons ini dipakai untuk endpoint bertanda peran guru — salin nilainya, lalu tempel di tombol Authorize.
     */
    #[BodyParameter('email', description: 'Email akun terdaftar.', required: true, type: 'string', format: 'email')]
    #[BodyParameter('password', description: 'Kata sandi akun.', required: true, type: 'string')]
    public function loginGuru(Request $request): JsonResponse
    {
        return $this->attemptRole($request, 'guru');
    }

    /**
     * Login superadmin: tukar email & kata sandi dengan token akses.
     *
     * Token dari respons ini dipakai untuk endpoint bertanda peran superadmin — salin nilainya, lalu tempel di tombol Authorize.
     */
    #[BodyParameter('email', description: 'Email akun terdaftar.', required: true, type: 'string', format: 'email')]
    #[BodyParameter('password', description: 'Kata sandi akun.', required: true, type: 'string')]
    public function loginSuperadmin(Request $request): JsonResponse
    {
        return $this->attemptRole($request, 'superadmin');
    }

    public function logout(Request $request): JsonResponse
    {
        if ($token = $request->user()?->currentAccessToken()) {
            $token->delete();
        }

        foreach (AuthContext::ROLES as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = AuthContext::roleOf($user);

        $payload = ['role' => $role, 'user' => $user];

        if ($user instanceof Siswa) {
            $this->gamification->syncStreak($user);
            $payload['exp'] = $user->exp()->first();
            $payload['strek'] = $user->strek()->first();
        }

        return response()->json($payload);
    }

    private function attemptRole(Request $request, string $role): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $model = AuthContext::modelFor($role);
        $user = $model::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 422);
        }

        $token = $user->createToken("{$role}-token")->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'role' => $role,
            'user' => $user,
            'token' => $token,
        ]);
    }
}
