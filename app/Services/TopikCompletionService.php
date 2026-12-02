<?php

namespace App\Services;

use App\Models\JawabanSiswa;
use App\Models\ProgresSiswa;
use App\Models\SertifikatSiswa;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Topik;
use App\Support\SidikSoal;
use Illuminate\Support\Collection;

/**
 * Sentralisasi evaluasi progres & kelayakan sertifikat per topik
 * untuk halaman Web (pilih-topik) maupun REST API (Flutter).
 */
class TopikCompletionService
{
    public const CERT_UNLOCKED = 'unlocked';

    public const CERT_PROFILE_INCOMPLETE = 'profile_incomplete';

    public const CERT_LOCKED = 'locked';

    /**
     * Evaluasi seluruh topik berurutan beserta status sertifikatnya untuk siswa.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function evaluateAllForSiswa(Siswa $siswa): Collection
    {
        $topikList = Topik::query()->with('units')->orderBy('urutan')->get();

        return $this->evaluateCollection($siswa, $topikList);
    }

    /**
     * Evaluasi satu topik beserta status sertifikatnya untuk siswa.
     *
     * @return array<string, mixed>
     */
    public function evaluateForSiswa(Siswa $siswa, Topik $topik): array
    {
        $topik->loadMissing('units');

        return $this->evaluateCollection($siswa, collect([$topik]))->first();
    }

    /**
     * @param  Collection<int, Topik>  $topikList
     * @return Collection<int, array<string, mixed>>
     */
    private function evaluateCollection(Siswa $siswa, Collection $topikList): Collection
    {
        if ($topikList->isEmpty()) {
            return collect();
        }

        $topikIds = $topikList->pluck('id');
        $allUnitIds = $topikList->pluck('units')->collapse()->pluck('id')->unique()->values();

        $soalRows = $allUnitIds->isNotEmpty()
            ? Soal::query()->whereIn('level_materi_id', $allUnitIds)->get(['id', 'level_materi_id'])
            : collect();
        $soalByUnit = $soalRows->groupBy('level_materi_id');
        $allSoalIds = $soalRows->pluck('id')->unique()->values();

        $jawabanBySoal = $allSoalIds->isNotEmpty()
            ? JawabanSiswa::query()
                ->where('siswa_id', $siswa->id)
                ->whereIn('soal_id', $allSoalIds)
                ->get(['soal_id', 'skor_tertinggi'])
                ->keyBy('soal_id')
            : collect();

        $unitSelesaiIds = $allUnitIds->isNotEmpty()
            ? ProgresSiswa::query()
                ->where('siswa_id', $siswa->id)
                ->where('status', ProgresSiswa::STATUS_SELESAI)
                ->whereIn('level_materi_id', $allUnitIds)
                ->pluck('level_materi_id')
            : collect();

        // Ambil semua versi, lalu pilih yang berlaku lebih dulu dan versi
        // terbaru sebagai cadangan agar sertifikat lama tetap bisa diverifikasi.
        $sertifikatByTopik = SertifikatSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->whereIn('topik_id', $topikIds)
            ->orderByDesc('berlaku')
            ->orderByDesc('diterbitkan_pada')
            ->get()
            ->unique('topik_id')
            ->keyBy('topik_id');

        $profilLengkap = ! $siswa->profilBelumLengkap();

        return $topikList->map(function (Topik $topik) use ($soalByUnit, $jawabanBySoal, $unitSelesaiIds, $sertifikatByTopik, $profilLengkap): array {
            $unitIds = $topik->units->pluck('id');
            $soalIds = $unitIds->flatMap(fn ($unitId) => ($soalByUnit->get($unitId) ?? collect())->pluck('id'));

            $totalSoal = $soalIds->count();
            $jawabanTopik = $soalIds->map(fn ($soalId) => $jawabanBySoal->get($soalId))->filter();
            $lulusCount = $jawabanTopik
                ->where('skor_tertinggi', '>=', QuizScoringService::PASS_THRESHOLD)
                ->count();

            $persen = $totalSoal > 0 ? (int) round(($lulusCount / $totalSoal) * 100) : 0;
            $rataSkor = $jawabanTopik->isNotEmpty() ? (int) round($jawabanTopik->avg('skor_tertinggi')) : 0;
            $unitSelesai = $unitIds->intersect($unitSelesaiIds)->count();

            $status = ($totalSoal > 0 && $lulusCount >= $totalSoal)
                ? 'selesai'
                : ($lulusCount > 0 ? 'berjalan' : 'anyar');

            /** @var SertifikatSiswa|null $sertifikat */
            $sertifikat = $sertifikatByTopik->get($topik->id);
            $kuisLulus = $totalSoal > 0 && $lulusCount >= $totalSoal;

            // Sertifikat hanya sah untuk susunan soal saat ia terbit. Bila guru
            // menambah/menghapus soal, sidik berubah dan sertifikat gugur:
            // tombol kembali terkunci sampai seluruh soal baru lulus.
            $sidikSekarang = SidikSoal::dariSoalIds($soalIds);
            $sertifikatBerlaku = $sertifikat !== null
                && $sertifikat->berlaku
                && $sertifikat->sidik_soal === $sidikSekarang;

            if ($sertifikatBerlaku) {
                $sertifikatStatus = self::CERT_UNLOCKED;
            } elseif ($kuisLulus && ! $profilLengkap) {
                $sertifikatStatus = self::CERT_PROFILE_INCOMPLETE;
            } elseif ($kuisLulus) {
                $sertifikatStatus = self::CERT_UNLOCKED;
            } else {
                $sertifikatStatus = self::CERT_LOCKED;
            }

            $eligible = $sertifikatStatus === self::CERT_UNLOCKED;

            return [
                'id' => $topik->id,
                'nama' => $topik->nama,
                'deskripsi' => $topik->deskripsi,
                'urutan' => (int) $topik->urutan,
                'total_unit' => $unitIds->count(),
                'unit_selesai' => $unitSelesai,
                'total_soal' => $totalSoal,
                'lulus_count' => $lulusCount,
                'persen' => $persen,
                'rata_skor' => $rataSkor,
                'status' => $status,
                'sertifikat' => [
                    'status' => $sertifikatStatus,
                    'eligible' => $eligible,
                    'sudah_terbit' => $sertifikatBerlaku,
                    // Guru mengubah soal setelah sertifikat terbit.
                    'perlu_terbit_ulang' => $sertifikat !== null && ! $sertifikatBerlaku,
                    'nomor_sertifikat' => $sertifikatBerlaku ? $sertifikat->nomor_sertifikat : null,
                    'kode_verifikasi' => $sertifikatBerlaku ? $sertifikat->kode_verifikasi : null,
                    'diterbitkan_pada' => $sertifikatBerlaku ? $sertifikat->diterbitkan_pada?->toIso8601String() : null,
                    'download_url' => $eligible ? url("/api/topik/{$topik->id}/sertifikat/download") : null,
                    'web_url' => $eligible ? route('siswa.topik.sertifikat', $topik->id) : null,
                    'web_download_url' => $eligible ? route('siswa.topik.sertifikat.download', $topik->id) : null,
                ],
            ];
        })->values();
    }
}
