<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LevelMateri;
use App\Models\ProgresSiswa;
use App\Models\Siswa;
use App\Models\Soal;
use App\Services\GamificationService;
use App\Services\JawabanService;
use App\Services\ProgresService;
use App\Services\QuizScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KuisController extends Controller
{
    public function __construct(
        private readonly QuizScoringService $scoring,
        private readonly GamificationService $gamification,
        private readonly ProgresService $progres,
        private readonly JawabanService $jawaban,
    ) {}

    /**
     * Jawab satu butir soal: nilai, beri EXP, perbarui streak (FR-3..FR-8, FR-10).
     *
     * Butuh token peran siswa (`POST /api/auth/siswa/login`). `soal_id` harus id soal yang
     * benar-benar ada — ambil salah satunya dari `GET /api/materi`; id asal-asalan dijawab
     * `422` oleh aturan `exists:soal,id`, dan level yang belum tercapai dijawab `403`.
     */
    public function jawab(Request $request): JsonResponse
    {
        $data = $request->validate([
            'soal_id' => ['required', 'integer', 'exists:soal,id'],
            'jawaban' => ['present'],
        ]);

        $siswa = $request->user();
        $soal = Soal::query()->with('levelMateri')->findOrFail($data['soal_id']);

        if ($siswa->profilBelumLengkap()) {
            return $this->tolakProfilBelumLengkap($siswa);
        }

        if ($soal->levelMateri && ! $this->progres->canStart($siswa, $soal->levelMateri)) {
            return response()->json(['message' => 'Materi belum tercapai.'], 403);
        }

        $hasil = $this->scoring->score($soal, $data['jawaban']);
        $catatan = $this->jawaban->record($siswa, $soal, $hasil);

        // Alur soal berikutnya sing konsisten karo website (FR-23):
        // prioritas soal durung tuntas maju, banjur bagian/level sabanjure.
        $nextSoal = $this->jawaban->nextSoal($siswa, $soal->levelMateri, $soal->id, $soal->pembahasan_id);

        return response()->json([
            'message' => $hasil['benar'] ? 'Jawaban benar!' : 'Jawaban belum tepat.',
            'benar' => $hasil['benar'],
            'skor' => $hasil['skor'],
            'skor_tertinggi' => $catatan['skor_tertinggi'],
            'detail' => $hasil['detail'],
            'kunci_jawaban' => $soal->kunci_jawaban,
            'exp_didapat' => $catatan['exp_didapat'],
            'reward_exp' => $catatan['reward_exp'],
            'level_selesai' => $catatan['level_selesai'],
            'level_berikutnya' => $catatan['level_berikutnya'],
            'next_soal_id' => $nextSoal?->id,
            'next_pembahasan_id' => $nextSoal?->pembahasan_id,
            'next_level_materi_id' => $nextSoal?->level_materi_id,
            'total_exp' => $catatan['total_exp'],
            'current_streak' => $catatan['current_streak'],
            'highest_streak' => $catatan['highest_streak'],
        ]);
    }

    /**
     * Selesaikan level: beri reward_exp dan buka level berikutnya (FR-2, FR-10).
     */
    public function selesai(Request $request): JsonResponse
    {
        $data = $request->validate([
            'level_materi_id' => ['required', 'integer', 'exists:level_materi,id'],
        ]);

        $siswa = $request->user();
        $level = LevelMateri::query()->findOrFail($data['level_materi_id']);

        if ($siswa->profilBelumLengkap()) {
            return $this->tolakProfilBelumLengkap($siswa);
        }

        if (! $this->progres->canStart($siswa, $level)) {
            return response()->json(['message' => 'Materi belum tercapai.'], 403);
        }

        if ($this->progres->statusFor($siswa, $level) === ProgresSiswa::STATUS_SELESAI) {
            return response()->json([
                'message' => "Level {$level->nama_materi} sudah diselesaikan.",
                'reward_exp' => 0,
                'total_exp' => (int) ($siswa->exp()->value('total_exp') ?? 0),
                'current_streak' => (int) ($siswa->strek()->value('current_streak') ?? 0),
            ]);
        }

        $this->progres->markSelesai($siswa, $level);
        $gamifikasi = $this->gamification->recordActivity($siswa, 0, (int) $level->reward_exp);

        return response()->json([
            'message' => "Level {$level->nama_materi} selesai.",
            'reward_exp' => (int) $level->reward_exp,
            'total_exp' => $gamifikasi['total_exp'],
            'current_streak' => $gamifikasi['current_streak'],
        ]);
    }

    /**
     * Sama dengan gerbang web: siswa yang NIS/kelasnya kosong tidak boleh
     * mengumpulkan EXP dulu, karena sertifikatnya nanti tidak bisa diterbitkan.
     */
    private function tolakProfilBelumLengkap(Siswa $siswa): JsonResponse
    {
        return response()->json([
            'message' => 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum mengerjakan kuis.',
            'perlu_lengkapi_profil' => true,
            'missing_fields' => $siswa->dataBelumLengkap(),
        ], 403);
    }
}
