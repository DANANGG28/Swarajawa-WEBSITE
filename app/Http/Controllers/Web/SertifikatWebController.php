<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\SertifikatBelumMemenuhiSyaratException;
use App\Http\Controllers\Controller;
use App\Models\SertifikatSiswa;
use App\Models\Siswa;
use App\Models\Topik;
use App\Services\SertifikatService;
use App\Services\TopikCompletionService;
use App\Support\AuthContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SertifikatWebController extends Controller
{
    public function __construct(private readonly SertifikatService $sertifikatService) {}

    /**
     * Halaman publik verifikasi keaslian sertifikat via nomor sertifikat atau kode UUID.
     */
    public function cekForm(Request $request): View
    {
        $query = trim((string) ($request->query('kode') ?? $request->query('nomor') ?? ''));
        $searched = $query !== '';
        $sertifikat = null;

        if ($searched) {
            $sertifikat = Str::isUuid($query)
                ? SertifikatSiswa::query()->where('kode_verifikasi', strtolower($query))->first()
                : SertifikatSiswa::query()
                    ->whereRaw('UPPER(nomor_sertifikat) = ?', [mb_strtoupper($query)])
                    ->first();
        }

        return view('verifikasi-sertif', [
            'query' => $query,
            'searched' => $searched,
            'sertifikat' => $sertifikat,
        ]);
    }

    /**
     * Halaman ucapan selamat & pratinjau sertifikat sebelum unduh PDF.
     */
    public function show(Request $request, Topik $topik): View|RedirectResponse
    {
        /** @var Siswa $siswa */
        $siswa = AuthContext::currentUser($request);

        try {
            $sertifikat = $this->sertifikatService->issueOrGet($siswa, $topik);

            return view('sertifikat.download-sertificate', [
                ...$this->sertifikatService->buildViewData($sertifikat),
                'topik' => $topik,
            ]);
        } catch (SertifikatBelumMemenuhiSyaratException $e) {
            return $this->ineligibleRedirect($e);
        }
    }

    /**
     * Unduh sertifikat topik dalam format PDF A4 Landscape.
     */
    public function download(Request $request, Topik $topik): Response|RedirectResponse
    {
        /** @var Siswa $siswa */
        $siswa = AuthContext::currentUser($request);

        try {
            $sertifikat = $this->sertifikatService->issueOrGet($siswa, $topik);

            return $this->sertifikatService->renderPdfResponse($sertifikat);
        } catch (SertifikatBelumMemenuhiSyaratException $e) {
            return $this->ineligibleRedirect($e);
        }
    }

    private function ineligibleRedirect(SertifikatBelumMemenuhiSyaratException $e): RedirectResponse
    {
        if ($e->reason() === TopikCompletionService::CERT_PROFILE_INCOMPLETE) {
            return redirect()
                ->route('siswa.profil.data')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('siswa.topik')
            ->with('error', $e->getMessage());
    }
}
