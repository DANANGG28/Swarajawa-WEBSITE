<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\SertifikatBelumMemenuhiSyaratException;
use App\Http\Controllers\Controller;
use App\Models\SertifikatSiswa;
use App\Models\Siswa;
use App\Models\Topik;
use App\Services\SertifikatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Layanan sertifikat penyelesaian kuis topik untuk aplikasi Flutter (Mobile & Web).
 */
class SertifikatController extends Controller
{
    public function __construct(private readonly SertifikatService $sertifikatService) {}

    /**
     * Daftar seluruh sertifikat topik yang telah diraih siswa login.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Siswa $siswa */
        $siswa = $request->user();

        $items = SertifikatSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('diterbitkan_pada')
            ->get()
            ->map(fn (SertifikatSiswa $sertifikat): array => $sertifikat->toApiArray())
            ->values();

        return response()->json(['data' => $items]);
    }

    /**
     * Cek kelayakan dan terbitkan/ambil metadata sertifikat untuk satu topik.
     */
    public function show(Request $request, Topik $topik): JsonResponse
    {
        /** @var Siswa $siswa */
        $siswa = $request->user();

        try {
            $sertifikat = $this->sertifikatService->issueOrGet($siswa, $topik);

            return response()->json(['data' => $sertifikat->toApiArray()]);
        } catch (SertifikatBelumMemenuhiSyaratException $e) {
            return $this->ineligibleResponse($e);
        }
    }

    /**
     * Unduh file binary PDF (A4 Landscape) sertifikat topik untuk klien Flutter (Dio).
     */
    public function download(Request $request, Topik $topik): Response|JsonResponse
    {
        /** @var Siswa $siswa */
        $siswa = $request->user();

        try {
            $sertifikat = $this->sertifikatService->issueOrGet($siswa, $topik);

            return $this->sertifikatService->renderPdfResponse($sertifikat);
        } catch (SertifikatBelumMemenuhiSyaratException $e) {
            return $this->ineligibleResponse($e);
        }
    }

    private function ineligibleResponse(SertifikatBelumMemenuhiSyaratException $e): JsonResponse
    {
        return response()->json([
            'message' => $e->getMessage(),
            'reason' => $e->reason(),
            ...$e->context(),
        ], $e->httpStatus());
    }
}
