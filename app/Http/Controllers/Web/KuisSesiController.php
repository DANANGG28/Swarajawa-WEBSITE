<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\JawabanSiswa;
use App\Models\LevelMateri;
use App\Models\Pembahasan;
use App\Models\ProgresSiswa;
use App\Models\Siswa;
use App\Models\Soal;
use App\Services\Ai\RagService;
use App\Services\Ai\StsService;
use App\Services\Ai\SttService;
use App\Services\Ai\TtsService;
use App\Services\Ai\VoiceTutorService;
use App\Services\GamificationService;
use App\Services\JawabanService;
use App\Services\ProgresService;
use App\Services\QuizScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sesi kuis web (Blade) — memakai ulang service yang sama dengan REST API.
 * Lima layar: FR-3, FR-4, FR-8 (STS), FR-7 (STT), FR-22 (tracing).
 */
class KuisSesiController extends Controller
{
    public function __construct(
        private readonly QuizScoringService $scoring,
        private readonly GamificationService $gamification,
        private readonly TtsService $tts,
        private readonly SttService $stt,
        private readonly StsService $sts,
        private readonly RagService $rag,
        private readonly ProgresService $progres,
        private readonly JawabanService $jawaban,
        private readonly VoiceTutorService $voiceTutor,
    ) {}

    public function pilihanGanda(): View|RedirectResponse
    {
        return $this->render('kuis.pilihan-ganda', Soal::TIPE_PILIHAN_GANDA, 'Pilihan Ganda');
    }

    public function susunUkara(): View|RedirectResponse
    {
        return $this->render('kuis.susun-ukara', Soal::TIPE_SUSUN_KALIMAT, 'Susun Kalimat');
    }

    public function wicaraAudio(): View|RedirectResponse
    {
        return $this->render('kuis.wicara-audio', Soal::TIPE_KUIS_SUARA, 'Kuis Bicara (STS)');
    }

    public function speakToText(): View|RedirectResponse
    {
        return $this->render('kuis.speak-to-text', Soal::TIPE_KUIS_SUARA, 'Latihan Speak to Text');
    }

    public function tracingAksara(): View|RedirectResponse
    {
        return $this->render('kuis.tracing-aksara', Soal::TIPE_MENULIS_AKSARA, 'Tracing Aksara');
    }

    /**
     * Mulai level: arahkan ke soal pertama yang belum tuntas ing level kasebut.
     * Otomatis nuduhake tipe kuis sing bener liwat urlForSoal().
     */
    public function mulaiLevel(Request $request, LevelMateri $levelMateri): RedirectResponse
    {
        $siswa = $this->siswa();

        if ($siswa->profilBelumLengkap()) {
            return redirect()->route('siswa.dashboard')
                ->with('perlu_lengkapi_profil', true)
                ->with('error', 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum memulai kuis.');
        }

        if (! $this->progres->canStart($siswa, $levelMateri)) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Materi belum terbuka. Selesaikan level sebelumnya terlebih dahulu.');
        }

        $pembahasanId = $request->integer('pembahasan_id') ?: null;
        $pembahasan = $pembahasanId
            ? Pembahasan::where('level_materi_id', $levelMateri->id)->find($pembahasanId)
            : null;

        $soal = null;

        if ($pembahasan) {
            $soal = $this->jawaban->firstUnfinishedInPembahasan($siswa, $pembahasan);
        }

        // Jika tidak ada soal yang belum selesai di pembahasan ini, cari di pembahasan lain dalam level
        $soal = $soal ?? $this->jawaban->firstUnfinishedInLevel($siswa, $levelMateri);

        // Jika semua soal pada level/pembahasan ini sudah tuntas dan siswa ingin mengulang materi (replay)
        if (! $soal) {
            $soal = $pembahasan
                ? Soal::where('pembahasan_id', $pembahasan->id)->orderBy('id')->first()
                : Soal::where('level_materi_id', $levelMateri->id)->orderBy('id')->first();
        }

        if (! $soal) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Belum ada soal pada level ini.');
        }

        return redirect()->to($this->urlForSoal($soal));
    }

    /**
     * Nilai jawaban (semua tipe) + catat EXP & streak.
     * EXP dihitung bertingkat: hanya selisih jika skor baru melebihi rekor sebelumnya.
     */
    public function jawab(Request $request): JsonResponse
    {
        $data = $request->validate([
            'soal_id' => ['required', 'integer', 'exists:soal,id'],
            'jawaban' => ['present'],
        ]);

        $soal = Soal::query()->with('levelMateri')->findOrFail($data['soal_id']);
        $siswa = $this->siswa();

        if ($siswa->profilBelumLengkap()) {
            return response()->json([
                'message' => 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum menjawab kuis.',
                'perlu_lengkapi_profil' => true,
            ], 403);
        }

        // FR-2: blokir bila level masih terkunci.
        if ($soal->levelMateri && ! $this->progres->canStart($siswa, $soal->levelMateri)) {
            return response()->json(['message' => 'Materi belum tercapai.'], 403);
        }

        $hasil = $this->scoring->score($soal, $data['jawaban']);
        $catatan = $this->jawaban->record($siswa, $soal, $hasil);

        $nextSoal = $this->jawaban->nextSoal($siswa, $soal->levelMateri, $soal->id, $soal->pembahasan_id);

        $nextLevelUrl = null;
        $nextLevelNama = $catatan['level_berikutnya'] ?? null;

        if ($catatan['level_selesai'] || (! $nextSoal && $soal->levelMateri)) {
            $nextLevel = LevelMateri::where('urutan', '>', $soal->levelMateri?->urutan)
                ->orderBy('urutan')
                ->first();

            if ($nextLevel && $this->progres->canStart($siswa, $nextLevel)) {
                $nextLevelUrl = route('kuis.mulai', $nextLevel->id);
                $nextLevelNama = $nextLevel->nama_materi;
            }
        }

        return response()->json([
            'benar' => $hasil['benar'],
            'skor' => $hasil['skor'],
            'skor_tertinggi' => $catatan['skor_tertinggi'],
            'detail' => $hasil['detail'],
            'kunci_jawaban' => $soal->kunci_jawaban,
            'exp_didapat' => $catatan['exp_didapat'],
            'reward_exp' => $catatan['reward_exp'],
            'level_selesai' => $catatan['level_selesai'],
            'level_berikutnya' => $nextLevelNama,
            'next_soal_id' => $nextSoal?->id,
            'next_url' => $nextSoal ? $this->urlForSoal($nextSoal) : null,
            'next_level_url' => $nextLevelUrl,
            'next_level_nama' => $nextLevelNama,
            'total_exp' => $catatan['total_exp'],
            'current_streak' => $catatan['current_streak'],
            'highest_streak' => $catatan['highest_streak'],
        ]);
    }

    public function tts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'teks' => ['required', 'string', 'max:1000'],
            'voice' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json($this->tts->synthesize($data['teks'], $data['voice'] ?? null));
    }

    public function stt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audio' => ['required', 'string', 'max:15000000'],
            'mock_transcript' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json($this->stt->transcribe($data['audio'], mockTranscript: $data['mock_transcript'] ?? null));
    }

    public function sts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audio' => ['required', 'string', 'max:15000000'],
            'teks_referensi' => ['required', 'string', 'max:1000'],
            'mock_transcript' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json($this->sts->respond($data['audio'], $data['teks_referensi'], $data['mock_transcript'] ?? null));
    }

    public function latihanNgomong(): View|RedirectResponse
    {
        if ($this->siswa()->profilBelumLengkap()) {
            return redirect()->route('siswa.dashboard')
                ->with('perlu_lengkapi_profil', true)
                ->with('error', 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum memulai latihan.');
        }

        return $this->render('kuis.latihan-ngomong', Soal::TIPE_KUIS_SUARA, 'Latihan Bicara');
    }

    /**
     * Latihan Ngomong (tidak dinilai, tanpa EXP) — feedback via RagService.
     */
    public function latihanNgomongJawab(Request $request): JsonResponse
    {
        $data = $request->validate([
            'soal_id' => ['required', 'integer', 'exists:soal,id'],
            'audio' => ['required', 'string', 'max:15000000'],
            'mock_transcript' => ['nullable', 'string', 'max:1000'],
        ]);

        $soal = Soal::query()->with('levelMateri')->findOrFail($data['soal_id']);
        $siswa = $this->siswa();

        if ($siswa->profilBelumLengkap()) {
            return response()->json([
                'message' => 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum memulai latihan.',
                'perlu_lengkapi_profil' => true,
            ], 403);
        }

        if ($soal->levelMateri && ! $this->progres->canStart($siswa, $soal->levelMateri)) {
            return response()->json(['message' => 'Materi belum tercapai.'], 403);
        }

        try {
            $kunci = $soal->kunci_jawaban ?? [];
            $referensi = (string) ($kunci['teks'] ?? $kunci['jawaban'] ?? '');

            $hasilStt = $this->stt->transcribe($data['audio'], 'jav', $data['mock_transcript'] ?? null);

            $prompt = "Kalimat referensi (yang seharusnya diucapkan siswa): \"{$referensi}\"\n"
                ."Hasil transkripsi ucapan siswa: \"{$hasilStt['text']}\"\n\n"
                .'Berikan feedback singkat (maksimal 2-3 kalimat) dalam Bahasa Indonesia yang ramah, '
                .'tentang bagian mana yang kurang tepat (kata yang hilang, tertukar, atau kemungkinan pelafalan '
                .'yang kurang jelas berdasarkan perbedaan teks). Kata atau frasa Bahasa Jawa yang sedang dibahas '
                .'boleh tetap dikutip dalam Bahasa Jawa. Jika hasil transkripsi sudah sangat mendekati '
                .'kalimat referensi, beri pujian singkat saja tanpa mengarang kekurangan. '
                .'Balas hanya teks feedback-nya saja, tanpa pembuka atau penutup tambahan.';

            $feedback = $this->rag->askDirect($prompt, 0.4, config('ai.feedback_model'), ['max_tokens' => 120])
                ?? 'Maaf, saran belum bisa dibuat saat ini. Silakan coba lagi.';

            $tts = $this->tts->synthesize($feedback, config('services.edge_tts.voice_feedback'));

            return response()->json([
                'mock' => (bool) ($hasilStt['mock'] || $tts['mock']),
                'transkripsi' => $hasilStt['text'],
                'feedback_text' => $feedback,
                'audio_url' => $tts['audio_url'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Latihan Ngomong (web) gagal: '.$e->getMessage());

            return response()->json(['message' => 'Gagal memproses audio, coba lagi.'], 500);
        }
    }

    /**
     * Interaksi Voice Tutor Dua Arah (Web) ala GoPrep.gg Preppy AI.
     */
    public function voiceTutorInteract(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audio' => ['nullable', 'file', 'mimetypes:audio/*,video/mp4,video/webm', 'max:15360'],
            'audio_base64' => ['nullable', 'string', 'max:15000000'],
            'mock_transcript' => ['nullable', 'string', 'max:1000'],
            'history' => ['nullable', 'array'],
            'context_mode' => ['nullable', 'string', 'in:free_talk,roleplay,vocabulary'],
        ]);

        try {
            $userText = '';
            $isMock = false;

            if ($request->hasFile('audio')) {
                $hasilStt = $this->stt->transcribeFile($request->file('audio'), 'jv', $data['mock_transcript'] ?? null);
                $userText = (string) ($hasilStt['text'] ?? '');
                $isMock = (bool) ($hasilStt['mock'] ?? false);
            } elseif (! empty($data['audio_base64'])) {
                $hasilStt = $this->stt->transcribe($data['audio_base64'], 'jv', $data['mock_transcript'] ?? null);
                $userText = (string) ($hasilStt['text'] ?? '');
                $isMock = (bool) ($hasilStt['mock'] ?? false);
            } elseif (! empty($data['mock_transcript'])) {
                $userText = trim($data['mock_transcript']);
            }

            $history = $data['history'] ?? [];
            $contextMode = $data['context_mode'] ?? 'free_talk';

            $tutorReply = $this->voiceTutor->generateReply($userText, $history, $contextMode);

            $voice = $tutorReply['voice'] ?? config('services.edge_tts.voice_feedback', 'id-ID-ArdiNeural');
            $tts = $this->tts->synthesize($tutorReply['balasan_teks'], $voice);

            return response()->json([
                'mock' => (bool) ($isMock || $tts['mock']),
                'transkripsi_siswa' => $userText,
                'balasan_teks' => $tutorReply['balasan_teks'],
                'expression' => $tutorReply['expression'],
                'suggested_repeat' => $tutorReply['suggested_repeat'],
                'vocabulary' => $tutorReply['vocabulary'],
                'audio_base64' => $tts['audio_base64'] ?? null,
                'audio_url' => $tts['audio_url'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Web Voice Tutor interact error: '.$e->getMessage());

            return response()->json(['message' => 'Gagal memproses percakapan: '.$e->getMessage()], 500);
        }
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:1000'],
            'session_id' => ['nullable', 'integer'],
        ]);

        $siswa = $this->siswa();
        $session = null;

        if (! empty($data['session_id'])) {
            $session = $siswa->chatSessions()->find($data['session_id']);
        }

        if (! $session) {
            $session = $siswa->chatSessions()->create([
                'judul' => Str::limit($data['pertanyaan'], 45),
            ]);
        }

        $session->messages()->create([
            'role' => 'user',
            'pesan' => $data['pertanyaan'],
        ]);

        $result = $this->rag->ask($data['pertanyaan']);

        $session->messages()->create([
            'role' => 'assistant',
            'pesan' => $result['jawaban'],
            'sumber' => $result['sumber'] ?? [],
        ]);

        $session->touch();

        return response()->json(array_merge($result, [
            'session_id' => $session->id,
            'session_title' => $session->judul,
        ]));
    }

    public function chatHistori(): JsonResponse
    {
        $sessions = $this->siswa()->chatSessions()
            ->latest('updated_at')
            ->take(20)
            ->get(['id', 'judul', 'updated_at']);

        return response()->json($sessions);
    }

    public function chatSesiShow(ChatSession $chatSession): JsonResponse
    {
        if ($chatSession->siswa_id !== $this->siswa()->id) {
            abort(403, 'Akses ditolak.');
        }

        $chatSession->load('messages');

        return response()->json([
            'id' => $chatSession->id,
            'judul' => $chatSession->judul,
            'messages' => $chatSession->messages->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'role' => $m->role,
                'pesan' => $m->pesan,
                'sumber' => $m->sumber,
                'waktu' => $m->created_at->format('H.i').' WIB',
            ]),
        ]);
    }

    public function chatSesiDestroy(ChatSession $chatSession): JsonResponse
    {
        if ($chatSession->siswa_id !== $this->siswa()->id) {
            abort(403, 'Akses ditolak.');
        }

        $chatSession->delete();

        return response()->json(['status' => 'ok']);
    }

    private function render(string $view, string $tipe, string $judul): View|RedirectResponse
    {
        $siswa = $this->siswa();

        if ($siswa->profilBelumLengkap()) {
            return redirect()->route('siswa.dashboard')
                ->with('perlu_lengkapi_profil', true)
                ->with('error', 'Lengkapi data diri (Kelas dan NIS) Anda terlebih dahulu sebelum memulai kuis.');
        }

        $this->gamification->syncStreak($siswa);
        $accessibleLevelIds = $this->levelIds($siswa->id);

        $soal = null;

        if (request()->filled('soal_id')) {
            $requestedId = (int) request('soal_id');
            $requestedSoal = Soal::query()->with(['levelMateri', 'pembahasan'])->find($requestedId);

            if ($requestedSoal) {
                // Jika tipe soal berbeda dengan layar saat ini, alihkan ke layar kuis yang sesuai
                if ($requestedSoal->tipe_soal !== $tipe) {
                    return redirect()->to($this->urlForSoal($requestedSoal));
                }
                $soal = $requestedSoal;
            }
        }

        $query = Soal::query()
            ->with(['levelMateri', 'pembahasan'])
            ->whereIn('level_materi_id', $accessibleLevelIds)
            ->where('tipe_soal', $tipe);

        if (request()->filled('level_materi_id')) {
            $levelId = (int) request('level_materi_id');
            if ($accessibleLevelIds->contains($levelId)) {
                $query->where('level_materi_id', $levelId);
            }
        }

        if (request()->filled('pembahasan_id')) {
            $query->where('pembahasan_id', (int) request('pembahasan_id'));
        }

        if (! $soal) {
            $selesaiSoalIds = JawabanSiswa::where('siswa_id', $siswa->id)
                ->where('skor_tertinggi', '>=', QuizScoringService::PASS_THRESHOLD)
                ->pluck('soal_id');

            $soal = (clone $query)
                ->whereNotIn('id', $selesaiSoalIds)
                ->orderBy('level_materi_id')
                ->orderBy('id')
                ->first();

            if (! $soal) {
                $soal = (clone $query)
                    ->orderBy('level_materi_id')
                    ->orderBy('id')
                    ->first();
            }
        }

        // Hitung progres sesi (nomor urut dan total soal di sesi pembahasan/level ini)
        $pembahasanId = request('pembahasan_id') ?: $soal?->pembahasan_id;
        $levelId = request('level_materi_id') ?: $soal?->level_materi_id;

        if ($pembahasanId) {
            $sessionSoalIds = Soal::where('pembahasan_id', $pembahasanId)->orderBy('id')->pluck('id')->all();
        } elseif ($levelId) {
            $sessionSoalIds = Soal::where('level_materi_id', $levelId)->orderBy('id')->pluck('id')->all();
        } else {
            $sessionSoalIds = (clone $query)->orderBy('id')->pluck('id')->all();
        }

        $total = count($sessionSoalIds);
        $currentIndex = $soal ? array_search($soal->id, $sessionSoalIds) : false;
        $nomor = $currentIndex !== false ? $currentIndex + 1 : ($soal ? 1 : 0);

        return view($view, [
            'judul' => $judul,
            'header' => [
                'nama' => $siswa->nama_lengkap,
                'kelas' => $siswa->kelas,
                'total_exp' => (int) ($siswa->exp()->value('total_exp') ?? 0),
                'streak' => (int) ($siswa->strek()->value('current_streak') ?? 0),
            ],
            'progress' => ['nomor' => $nomor, 'total' => $total],
            'soal' => $soal ? $this->payload($soal) : null,
        ]);
    }

    public function urlForPembahasan(Pembahasan $pembahasan): string
    {
        return route('kuis.mulai', [
            'levelMateri' => $pembahasan->level_materi_id,
            'pembahasan_id' => $pembahasan->id,
        ]);
    }

    public function urlForSoal(Soal $soal): string
    {
        $params = ['soal_id' => $soal->id, 'level_materi_id' => $soal->level_materi_id];

        if ($soal->pembahasan_id) {
            $params['pembahasan_id'] = $soal->pembahasan_id;
        }

        return match ($soal->tipe_soal) {
            Soal::TIPE_PILIHAN_GANDA => route('kuis.pilihan-ganda', $params),
            Soal::TIPE_SUSUN_KALIMAT => route('kuis.susun-ukara', $params),
            Soal::TIPE_MENULIS_AKSARA => route('kuis.tracing-aksara', $params),
            Soal::TIPE_KUIS_SUARA => route('kuis.wicara-audio', $params),
            default => route('kuis.pilihan-ganda', $params),
        };
    }

    /**
     * @return Collection<int, int>
     */
    private function levelIds(int $siswaId)
    {
        return ProgresSiswa::query()
            ->where('siswa_id', $siswaId)
            ->where('status', '!=', ProgresSiswa::STATUS_TERKUNCI)
            ->pluck('level_materi_id');
    }

    /**
     * Payload soal yang aman untuk klien (tanpa kunci jawaban objektif).
     *
     * @return array<string, mixed>
     */
    private function payload(Soal $soal): array
    {
        $kunci = $soal->kunci_jawaban ?? [];
        $opsi = $soal->opsi_jawaban ?? [];

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe_soal,
            'pertanyaan' => $soal->pertanyaan,
            'bobot_exp' => (int) $soal->bobot_exp,
            'media_audio_url' => $soal->media_audio_url,
            'level' => [
                'id' => $soal->levelMateri?->id,
                'nama' => $soal->levelMateri?->nama_materi,
                'urutan' => $soal->levelMateri?->urutan,
                'urutan_unit' => $this->unitNumber($soal->levelMateri),
            ],
            'pembahasan' => [
                'id' => $soal->pembahasan?->id,
                'nama' => $soal->pembahasan?->nama,
                'urutan' => $soal->pembahasan?->urutan,
            ],
            'opsi' => $opsi,
            'teks_referensi' => $soal->tipe_soal === Soal::TIPE_KUIS_SUARA ? ($kunci['teks'] ?? null) : null,
            'aksara' => is_array($opsi) ? ($opsi['aksara'] ?? $soal->soal_aksara) : $soal->soal_aksara,
            'soal_aksara' => $soal->soal_aksara,
            'soal_latin' => $soal->soal_latin,
            'petunjuk' => is_array($opsi) ? ($opsi['petunjuk'] ?? null) : null,
            'paths' => $soal->tipe_soal === Soal::TIPE_MENULIS_AKSARA ? ($kunci['paths'] ?? null) : null,
        ];
    }

    /**
     * Nomor unit relatif ing topik (bagian): unit pisanan saben topik iku 1.
     */
    private function unitNumber(?LevelMateri $level): ?int
    {
        if (! $level) {
            return null;
        }

        return LevelMateri::query()
            ->when($level->topik_id, fn ($q) => $q->where('topik_id', $level->topik_id))
            ->where('urutan', '<=', $level->urutan)
            ->count();
    }

    private function siswa(): Siswa
    {
        /** @var Siswa $siswa */
        $siswa = Auth::guard('siswa')->user();

        return $siswa;
    }
}
