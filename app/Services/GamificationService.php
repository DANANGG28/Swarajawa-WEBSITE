<?php

namespace App\Services;

use App\Models\Exp;
use App\Models\Siswa;
use App\Models\Strek;

/**
 * Gamifikasi: EXP, streak harian, dan leaderboard — FR-10.
 */
class GamificationService
{
    /**
     * Catat aktivitas belajar: tambah EXP dan perbarui streak harian.
     *
     * Aturan streak: +1 bila aktivitas terakhir kemarin, reset ke 1 bila
     * bolong lebih dari 24 jam, dan tidak berubah bila sudah aktif hari ini.
     *
     * @return array{total_exp: int, current_streak: int, highest_streak: int}
     */
    public function recordActivity(Siswa $siswa, int $expGained = 0, int $rewardExp = 0): array
    {
        $exp = Exp::firstOrCreate(['siswa_id' => $siswa->id], ['total_exp' => 0]);
        $exp->total_exp += ($expGained + $rewardExp);
        $exp->save();

        $strek = Strek::firstOrCreate(
            ['siswa_id' => $siswa->id],
            ['current_streak' => 0, 'highest_streak' => 0],
        );

        $today = now()->startOfDay();
        $last = $strek->last_activity_date?->copy()->startOfDay();

        if ($last === null) {
            $strek->current_streak = 1;
        } elseif ($last->equalTo($today)) {
            // Sudah aktif hari ini — streak tidak bertambah lagi.
        } elseif ($last->equalTo($today->copy()->subDay())) {
            $strek->current_streak += 1;
        } else {
            $strek->current_streak = 1;
        }

        $strek->last_activity_date = $today;
        $strek->highest_streak = max($strek->highest_streak, $strek->current_streak);
        $strek->save();

        return [
            'total_exp' => (int) $exp->total_exp,
            'current_streak' => (int) $strek->current_streak,
            'highest_streak' => (int) $strek->highest_streak,
        ];
    }

    public function addExp(Siswa $siswa, int $amount): Exp
    {
        $exp = Exp::firstOrCreate(['siswa_id' => $siswa->id], ['total_exp' => 0]);
        $exp->total_exp = max(0, $exp->total_exp + $amount);
        $exp->save();

        return $exp;
    }

    /**
     * Reset streak yang sudah kedaluwarsa (>24 jam tanpa aktivitas).
     */
    public function syncStreak(Siswa $siswa): Strek
    {
        $strek = Strek::firstOrCreate(
            ['siswa_id' => $siswa->id],
            ['current_streak' => 0, 'highest_streak' => 0],
        );

        $last = $strek->last_activity_date?->copy()->startOfDay();

        if ($last !== null && $last->lt(now()->startOfDay()->subDay())) {
            $strek->current_streak = 0;
            $strek->save();
        }

        return $strek;
    }

    /**
     * @return array<int, array{peringkat: int, siswa_id: string, nama: string, kelas: ?string, foto: ?string, foto_url: ?string, total_exp: int}>
     */
    public function leaderboard(?string $kelas = null, ?int $limit = 20): array
    {
        // Basis query adalah `siswa`, bukan `exp`, agar siswa yang belum pernah
        // mengerjakan soal (belum punya baris `exp`) tetap tampil dengan 0 EXP.
        $query = Siswa::query()
            ->leftJoin('exp', 'exp.siswa_id', '=', 'siswa.id')
            ->select('siswa.*')
            ->selectRaw('COALESCE(exp.total_exp, 0) AS total_exp_urut')
            ->orderByDesc('total_exp_urut')
            ->orderBy('siswa.nama_lengkap');

        if ($kelas) {
            $query->where('siswa.kelas', $kelas);
        }

        return $query->limit($limit)->get()->values()->map(fn (Siswa $siswa, int $index): array => [
            'peringkat' => $index + 1,
            'siswa_id' => $siswa->id,
            'nama' => $siswa->nama_lengkap ?? '-',
            'kelas' => $siswa->kelas,
            'foto' => $siswa->foto,
            'foto_url' => $siswa->foto_url,
            'total_exp' => (int) $siswa->total_exp_urut,
        ])->all();
    }

    /**
     * Peringkat seorang siswa pada papan skor (1 = teratas), memakai skala yang
     * sama dengan leaderboard(): siswa tanpa baris `exp` dihitung 0 EXP.
     */
    public function rankFor(Siswa $siswa, ?string $kelas = null): int
    {
        $myExp = (int) (Exp::where('siswa_id', $siswa->id)->value('total_exp') ?? 0);

        $query = Siswa::query()
            ->leftJoin('exp', 'exp.siswa_id', '=', 'siswa.id')
            ->whereRaw('COALESCE(exp.total_exp, 0) > ?', [$myExp]);

        if ($kelas) {
            $query->where('siswa.kelas', $kelas);
        }

        return $query->count() + 1;
    }
}
