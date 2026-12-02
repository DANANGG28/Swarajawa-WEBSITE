<?php

namespace App\Services;

use App\Exceptions\SertifikatBelumMemenuhiSyaratException;
use App\Models\SertifikatSiswa;
use App\Models\Siswa;
use App\Models\Topik;
use App\Support\SidikSoal;
use Barryvdh\DomPDF\PDF;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Penerbitan snapshot sertifikat topik dan rendering PDF in-memory (tanpa menumpuk file di server).
 */
class SertifikatService
{
    public function __construct(private readonly TopikCompletionService $completion) {}

    /**
     * Terbitkan snapshot sertifikat baru jika memenuhi syarat, atau ambil snapshot
     * yang masih berlaku (sidik soalnya sama dengan susunan soal terkini).
     *
     * Bila guru mengubah soal setelah sertifikat terbit, sertifikat lama ditandai
     * tidak berlaku dan siswa harus meluluskan soal baru sebelum memperoleh
     * sertifikat versi baru.
     *
     * @throws SertifikatBelumMemenuhiSyaratException
     */
    public function issueOrGet(Siswa $siswa, Topik $topik): SertifikatSiswa
    {
        $evaluation = $this->completion->evaluateForSiswa($siswa, $topik);
        $certStatus = $evaluation['sertifikat']['status'] ?? TopikCompletionService::CERT_LOCKED;

        if ($certStatus === TopikCompletionService::CERT_PROFILE_INCOMPLETE) {
            throw new SertifikatBelumMemenuhiSyaratException(
                'Lengkapi data diri (NIS dan Kelas) Anda terlebih dahulu sebelum mengunduh sertifikat.',
                TopikCompletionService::CERT_PROFILE_INCOMPLETE,
                422,
                ['missing_fields' => $siswa->dataBelumLengkap()],
            );
        }

        if ($certStatus !== TopikCompletionService::CERT_UNLOCKED) {
            $perluTerbitUlang = (bool) ($evaluation['sertifikat']['perlu_terbit_ulang'] ?? false);

            throw new SertifikatBelumMemenuhiSyaratException(
                $perluTerbitUlang
                    ? 'Soal pada topik ini telah diperbarui. Kerjakan dan luluskan seluruh soal terbaru dengan skor minimal '.QuizScoringService::PASS_THRESHOLD.' untuk menerbitkan sertifikat baru.'
                    : 'Selesaikan seluruh soal kuis pada topik ini dengan skor minimal '.QuizScoringService::PASS_THRESHOLD.' untuk membuka sertifikat.',
                TopikCompletionService::CERT_LOCKED,
                403,
                ['progres' => $evaluation, 'perlu_terbit_ulang' => $perluTerbitUlang],
            );
        }

        $sidikSoal = SidikSoal::untukTopik($topik->id);

        try {
            return DB::transaction(function () use ($siswa, $topik, $evaluation, $sidikSoal): SertifikatSiswa {
                $existing = SertifikatSiswa::query()
                    ->where('siswa_id', $siswa->id)
                    ->where('topik_id', $topik->id)
                    ->where('berlaku', true)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->sidik_soal === $sidikSoal) {
                    return $existing;
                }

                // Susunan soal berubah: versi lama tetap tersimpan sebagai
                // riwayat (masih bisa diverifikasi) tetapi tidak berlaku lagi.
                SertifikatSiswa::query()
                    ->where('siswa_id', $siswa->id)
                    ->where('topik_id', $topik->id)
                    ->where('berlaku', true)
                    ->update(['berlaku' => false]);

                $issuedAt = now();
                $urutan = max(0, (int) $topik->urutan);

                $sertifikat = SertifikatSiswa::create([
                    'siswa_id' => $siswa->id,
                    'topik_id' => $topik->id,
                    'nomor_sertifikat' => 'TMP-'.Str::uuid(),
                    'kode_verifikasi' => (string) Str::uuid(),
                    'sidik_soal' => $sidikSoal,
                    'berlaku' => true,
                    'nama_siswa_snapshot' => $siswa->nama_lengkap,
                    'nis_snapshot' => $siswa->nis,
                    'kelas_snapshot' => $siswa->kelas,
                    'nama_topik_snapshot' => $topik->nama,
                    'urutan_topik_snapshot' => $urutan,
                    'total_unit_snapshot' => (int) $evaluation['total_unit'],
                    'total_soal_snapshot' => (int) $evaluation['total_soal'],
                    'rata_skor_snapshot' => max(0, min(100, (int) $evaluation['rata_skor'])),
                    'diterbitkan_pada' => $issuedAt,
                ]);

                // Nomor memakai kode record (bukan id): id kini UUID, dan
                // nomor sertifikat harus tetap pendek serta stabil dibaca.
                $sertifikat->nomor_sertifikat = sprintf(
                    'SINAU/%s/T%02d/%s',
                    $issuedAt->format('Y'),
                    $urutan,
                    $sertifikat->kode
                );
                $sertifikat->save();

                return $sertifikat->fresh();
            });
        } catch (UniqueConstraintViolationException) {
            // Permintaan paralel sudah menerbitkan versi berlaku lebih dulu.
            return SertifikatSiswa::query()
                ->where('siswa_id', $siswa->id)
                ->where('topik_id', $topik->id)
                ->where('berlaku', true)
                ->firstOrFail();
        }
    }

    /**
     * Siapkan data tampilan sertifikat untuk pratinjau Blade maupun rendering PDF.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(SertifikatSiswa $sertifikat, bool $forPdf = false): array
    {
        $logoPath = public_path('apple-touch-icon.png');
        $logoDataUri = null;
        if (is_file($logoPath) && (! $forPdf || extension_loaded('gd'))) {
            $logoDataUri = 'data:image/png;base64,'.base64_encode((string) File::get($logoPath));
        }

        $hasJavaneseScript = (bool) preg_match(
            '/[\x{A980}-\x{A9DF}]/u',
            $sertifikat->nama_siswa_snapshot.' '.$sertifikat->nama_topik_snapshot
        );
        $fontPath = public_path('fonts/NotoSansJavanese.ttf');
        $javaneseFontPath = ($hasJavaneseScript && is_file($fontPath)) ? $fontPath : null;

        $tanggalTerbit = $sertifikat->diterbitkan_pada
            ? $sertifikat->diterbitkan_pada->copy()->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');

        return [
            'sertifikat' => $sertifikat,
            'logoDataUri' => $logoDataUri,
            'javaneseFontPath' => $javaneseFontPath,
            'tanggalTerbit' => $tanggalTerbit,
        ];
    }

    /**
     * Render file PDF A4 Landscape secara in-memory dan bersihkan direktori sementara setelah selesai.
     */
    public function renderPdfBytes(SertifikatSiswa $sertifikat): string
    {
        $viewData = $this->buildViewData($sertifikat, forPdf: true);

        $fontCacheDir = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($fontCacheDir);

        // Direktori sementara unik per render lalu dihapus pada blok finally agar file tidak menumpuk.
        $renderTempDir = sys_get_temp_dir().'/sinau-dompdf-'.Str::uuid();
        File::ensureDirectoryExists($renderTempDir);

        try {
            /** @var PDF $pdf */
            $pdf = app('dompdf.wrapper');
            $pdf->setOption([
                'fontDir' => $fontCacheDir,
                'fontCache' => $fontCacheDir,
                'tempDir' => $renderTempDir,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'Helvetica',
            ]);
            $pdf->setPaper('a4', 'landscape');
            $pdf->loadView('sertifikat.pdf', $viewData);

            return $pdf->output();
        } finally {
            File::deleteDirectory($renderTempDir);
        }
    }

    /**
     * Kembalikan HTTP response binary PDF untuk diunduh Web browser maupun Flutter Dio.
     */
    public function renderPdfResponse(SertifikatSiswa $sertifikat): Response
    {
        $pdfBytes = $this->renderPdfBytes($sertifikat);
        $filename = $sertifikat->downloadFilename();
        $fallback = str_replace('%', '', Str::ascii($filename));

        return new Response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $filename, $fallback),
            'Content-Length' => (string) strlen($pdfBytes),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
