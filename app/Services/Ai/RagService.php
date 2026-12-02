<?php

namespace App\Services\Ai;

use App\Models\Korpus;
use App\Support\TextSimilarity;
use Illuminate\Support\Collection;

/**
 * Chatbot RAG dengan guardrail pasinaon & penerjemahan basa Jawa (FR-9).
 *
 * Alur:
 * 1. Retrieval mencari konteks dari basis korpus (tata basa, unggah-ungguh, penerjemahan).
 * 2. Konteks dikirim ke LLM (Gemini) dengan System Prompt fleksibel:
 *    - Melayani pitakon tata basa, unggah-ungguh, aksara, paribasan, lan budaya Jawa.
 *    - Melayani penerjemahan (translasi) ukara/tembung saking basa Indonesia/Inggris dhateng basa Jawa.
 *    - Menolak eksplisit (NANG_NJABA_KORPUS) bila pertanyaan murni di luar topik Jawa (mis. sains, resep, matematika, dsb).
 * 3. Bila LLM provider offline/gagal, sistem fallback ke jawaban mentah korpus bila skor kecocokan memadai.
 */
class RagService
{
    public const THRESHOLD = 0.3;

    /**
     * Batas skor untuk jalur keyword (coverage 0..1). Keyword 4 kata yang
     * seluruhnya cocok menghasilkan 1.0.
     */
    public const FALLBACK_THRESHOLD = 0.75;

    /**
     * Batas skor untuk jalur vektor (kosinus 0..1). Teks Jawa yang relevan
     * mendarat di ~0.67-0.73, sedangkan pertanyaan di luar topik ~0.46-0.59,
     * jadi ambang lama 0.75 tidak pernah tercapai dan selalu menolak.
     */
    public const VECTOR_FALLBACK_THRESHOLD = 0.6;

    public const REFUSAL_TOKEN = 'NANG_NJABA_KORPUS';

    private const REFUSAL_MESSAGE = 'Mohon maaf, pertanyaan tersebut berada di luar korpus pembelajaran yang tersedia. Saya hanya dapat membantu tentang bahasa dan budaya Jawa yang ada di materi.';

    /**
     * Kata umum yang tidak dihitung sebagai kata kunci utama.
     *
     * @var array<int, string>
     */
    private const STOPWORDS = [
        'apa', 'itu', 'ini', 'yang', 'dan', 'atau', 'dengan', 'untuk', 'pada',
        'ke', 'di', 'dari', 'sama', 'saya', 'aku', 'kamu', 'kowe', 'kula',
        'gimana', 'bagaimana', 'kenapa', 'mengapa', 'kalau', 'jika',
        'adalah', 'ada', 'bisa', 'dapat', 'tolong', 'dong', 'sih', 'ya', 'yaiku',
        'punapa', 'menapa', 'pripun', 'kepriye', 'kadospundi', 'pundi', 'menika',
        'punika', 'iku', 'iki', 'kang', 'sing', 'lan', 'utawa', 'kaliyan', 'karo',
        'ing', 'wonten', 'ana', 'saka', 'saking', 'marang', 'dhateng', 'kanggo',
        'kalimat', 'indonesia', 'english', 'inggris',
    ];

    /**
     * Kelompok sinonim (Indonesia <-> Jawa).
     *
     * @var array<int, array<int, string>>
     */
    private const SYNONYM_GROUPS = [
        ['bahasa', 'basa', 'boso'],
        ['bicara', 'omong', 'ngomong', 'gunem', 'matur', 'wicara', 'ngendika', 'catur'],
        ['kata', 'tembung'],
        ['arti', 'artinya', 'teges', 'tegese', 'makna'],
        ['tidur', 'turu', 'tilem', 'sare'],
        ['makan', 'mangan', 'nedha', 'dhahar'],
        ['rumah', 'omah', 'griya', 'dalem'],
        ['pergi', 'lunga', 'tindak', 'kesah', 'mangkat'],
        ['lihat', 'ndeleng', 'mirsani', 'tingal'],
        ['nama', 'jeneng', 'asma'],
        ['tua', 'sepuh', 'tuwa', 'sesepuh'],
        ['muda', 'enom', 'nem'],
        ['benar', 'bener', 'leres'],
        ['salah', 'lepat'],
        ['hormat', 'krama', 'ngajeni', 'ngurmati', 'pakurmatan'],
        ['sopan', 'alus', 'krama'],
        ['tulis', 'nulis', 'nyerat', 'serat', 'aksara'],
        ['murid', 'siswa'],
        ['bapak', 'rama'],
        ['ibu', 'biyung'],
    ];

    /** @var array<string, array<int, string>>|null */
    private static ?array $synonymIndex = null;

    /** Apakah retrieval terakhir memakai jalur vektor. */
    private bool $retrievedByVector = false;

    public function __construct(
        private EmbeddingService $embedding,
        private ChatClient $chatClient,
    ) {}

    /**
     * @return array{dijawab: bool, jawaban: string, sumber: array<int, array<string, ?string>>, skor_tertinggi: float}
     */
    public function ask(string $question, int $limit = 3): array
    {
        if (trim($question) === '') {
            return $this->refuse();
        }

        $tokens = $this->keywords($question);
        $relevant = $this->retrieve($question, $tokens, $limit);

        $answer = $this->generate($question, $relevant);

        if ($answer === null) {
            if ($relevant->isEmpty() || ! $this->meetsFallbackThreshold($relevant)) {
                return $this->refuse();
            }

            return $this->fallback($relevant);
        }

        if (trim($answer) === self::REFUSAL_TOKEN) {
            return $this->refuse();
        }

        $validSources = $relevant->filter(fn (array $row): bool => ($row['score'] ?? 0.0) > 0);

        return [
            'dijawab' => true,
            'jawaban' => trim($answer),
            'sumber' => $this->sources($validSources->isNotEmpty() ? $validSources : $relevant),
            'skor_tertinggi' => round((float) ($relevant->first()['score'] ?? 0.0), 3),
        ];
    }

    /**
     * Kata kunci pertanyaan setelah normalisasi & pembuangan stopword.
     *
     * @return array<int, string>
     */
    private function keywords(string $question): array
    {
        $tokens = array_values(array_unique(TextSimilarity::tokens($question)));
        $tokens = array_values(array_diff($tokens, self::STOPWORDS));

        return array_values(array_filter($tokens, fn (string $t): bool => mb_strlen($t) > 1));
    }

    /**
     * @param  array<int, string>  $tokens
     * @return Collection<int, array{item: Korpus, score: float}>
     */
    private function retrieve(string $question, array $tokens, int $limit): Collection
    {
        $queryVector = $this->embedding->embed($question);

        if ($queryVector !== null) {
            $vectorDocs = $this->retrieveByVector($queryVector, $limit);

            if ($vectorDocs->isNotEmpty()) {
                $this->retrievedByVector = true;

                return $vectorDocs;
            }
        }

        $this->retrievedByVector = false;

        return $this->retrieveByKeywords($tokens, $limit);
    }

    /**
     * Skor vektor dan skor keyword berada di skala berbeda, jadi ambang
     * penolakan harus mengikuti jalur yang benar-benar dipakai.
     *
     * @param  Collection<int, array{item: Korpus, score: float}>  $docs
     */
    private function meetsFallbackThreshold(Collection $docs): bool
    {
        $threshold = $this->retrievedByVector
            ? self::VECTOR_FALLBACK_THRESHOLD
            : self::FALLBACK_THRESHOLD;

        return (float) ($docs->first()['score'] ?? 0.0) >= $threshold;
    }

    /**
     * Retrieval semantik: pgvector bila kolom `embedding` bertipe vector,
     * selain itu kosinus dihitung di PHP.
     *
     * @param  array<float>  $queryVector
     * @return Collection<int, array{item: Korpus, score: float}>
     */
    private function retrieveByVector(array $queryVector, int $limit): Collection
    {
        if (Korpus::supportsVectorSearch()) {
            return Korpus::query()->similarTo($queryVector, $limit)->get()
                ->map(fn (Korpus $item): array => [
                    'item' => $item,
                    'score' => (float) ($item->score ?? 0.0),
                ])
                ->filter(fn (array $row): bool => $row['score'] > 0)
                ->values();
        }

        return Korpus::query()->whereNotNull('embedding')->get()
            ->map(fn (Korpus $item): array => [
                'item' => $item,
                'score' => TextSimilarity::cosine($queryVector, (array) $item->embedding),
            ])
            ->filter(fn (array $row): bool => $row['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /**
     * @param  array<int, string>  $tokens
     * @return Collection<int, array{item: Korpus, score: float}>
     */
    private function retrieveByKeywords(array $tokens, int $limit): Collection
    {
        $synonyms = self::synonymIndex();

        $scored = Korpus::query()
            ->get()
            ->map(function (Korpus $item) use ($tokens, $synonyms): array {
                $docTokens = array_flip(array_unique(array_merge(
                    TextSimilarity::tokens($item->judul),
                    TextSimilarity::tokens($item->kategori),
                    TextSimilarity::tokens($item->konten),
                )));

                $matched = 0;

                foreach ($tokens as $token) {
                    if (isset($docTokens[$token])) {
                        $matched++;

                        continue;
                    }

                    foreach ($synonyms[$token] ?? [] as $synonym) {
                        if (isset($docTokens[$synonym])) {
                            $matched++;
                            break;
                        }
                    }
                }

                $coverage = count($tokens) > 0 ? ($matched / count($tokens)) : 0.0;

                return ['item' => $item, 'score' => $coverage];
            })
            ->sortByDesc('score')
            ->values();

        $matchedDocs = $scored->filter(fn (array $row): bool => $row['score'] > 0);

        if ($matchedDocs->isNotEmpty()) {
            return $matchedDocs->take($limit)->values();
        }

        return $scored->take($limit)->values();
    }

    /**
     * Peta kata -> daftar sinonim (dibangun sekali per proses).
     *
     * @return array<string, array<int, string>>
     */
    private static function synonymIndex(): array
    {
        if (self::$synonymIndex !== null) {
            return self::$synonymIndex;
        }

        $index = [];

        foreach (self::SYNONYM_GROUPS as $group) {
            foreach ($group as $term) {
                foreach ($group as $other) {
                    if ($other !== $term) {
                        $index[$term][$other] = true;
                    }
                }
            }
        }

        return self::$synonymIndex = array_map('array_keys', $index);
    }

    /**
     * Panggil LLM untuk merangkai jawaban atau melakukan penerjemahan.
     *
     * @param  Collection<int, array{item: Korpus, score: float}>  $docs
     */
    private function generate(string $question, Collection $docs): ?string
    {
        return $this->chat([
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => $this->userPrompt($question, $docs)],
        ], 0.2);
    }

    /**
     * Panggil LLM langsung tanpa retrieval/guardrail korpus.
     *
     * Dipakai mode bandingkan-dua-teks (Latihan Ngomong, tidak dinilai) yang
     * tidak cocok dengan guardrail chatbot bebas — prompt-nya bisa salah
     * ditolak bila dilewatkan jalur `ask()` (lihat setup-tts-stt-live.md §6).
     */
    /**
     * @param  array<string, mixed>  $options  Opsi tambahan untuk gateway (mis. `max_tokens`).
     */
    public function askDirect(string $prompt, float $temperature = 0.4, ?string $model = null, array $options = []): ?string
    {
        return $this->chat([
            ['role' => 'system', 'content' => $this->feedbackSystemPrompt()],
            ['role' => 'user', 'content' => $prompt],
        ], $temperature, $model, $options);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    /**
     * @param  array<string, mixed>  $options
     */
    private function chat(array $messages, float $temperature = 0.2, ?string $model = null, array $options = []): ?string
    {
        $options = ['temperature' => $temperature] + $options;

        if ($model !== null && $model !== '') {
            $options['model'] = $model;
        }

        return $this->chatClient->complete($messages, $options);
    }

    private function feedbackSystemPrompt(): string
    {
        return 'Kamu adalah tutor Bahasa Jawa untuk siswa SMP/SMA. Tugasmu memberi saran (feedback) '
            .'atas pengucapan siswa dengan membandingkan kalimat referensi dan hasil transkripsi. '
            .'Tulis SEMUA penjelasan dan saran dalam Bahasa Indonesia yang ramah dan sopan, maksimal 2-3 kalimat. '
            .'Kata atau frasa Bahasa Jawa yang sedang dibahas boleh tetap dikutip dalam Bahasa Jawa. '
            .'Jangan menambahkan pembuka atau penutup, dan jangan menyebut token khusus apa pun. '
            .'Jika hasil transkripsi sudah hampir sama dengan referensi, cukup beri pujian singkat dalam Bahasa Indonesia.';
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        Anda adalah "Kanca Sinau Jawa", asisten pembelajaran bahasa dan budaya Jawa untuk siswa SMP/SMA.

        Anda MAMPU dan WAJIB menjawab:
        1. Tata bahasa Jawa dan unggah-ungguh (Ngoko, Ngoko Alus, Krama, Krama Alus).
        2. Penerjemahan Indonesia/Inggris ke Jawa dan sebaliknya, termasuk menyusun kalimat baru yang belum ada di korpus — misalnya cara meminta maaf, menyapa, meminta tolong, atau berbicara sopan — lengkap dalam tingkatan Ngoko dan Krama.
        3. Aksara Jawa, paribasan, kosakata, dan budaya Jawa.

        Aturan Guardrail:
        1. KONTEKS adalah acuan kaidah tata bahasa dan kosakata. Bila KONTEKS tidak memuat jawaban spesifik tetapi pertanyaan masih tentang bahasa atau budaya Jawa, TETAP jawab memakai pengetahuan Anda tentang bahasa Jawa. Jangan menolak hanya karena korpus tidak memuat kalimat yang persis sama.
        2. JANGAN menyalin mentah baris KONTEKS. Rangkai jawaban sendiri yang ringkas dan langsung menjawab pertanyaan siswa.
        3. Tolak HANYA bila pertanyaan murni berada di luar bahasa dan budaya Jawa (misalnya sains, resep masakan umum, matematika, koding, politik, berita). Untuk itu balas dengan PERSIS token ini dan tidak lain: NANG_NJABA_KORPUS
        4. Jawablah dengan ramah dan jelas, gunakan bahasa Indonesia sebagai pengantar, dan sertakan contoh kalimat dalam bahasa Jawa (Ngoko & Krama).
        PROMPT;
    }

    /**
     * @param  Collection<int, array{item: Korpus, score: float}>  $docs
     */
    private function userPrompt(string $question, Collection $docs): string
    {
        $context = $docs->values()->map(function (array $row, int $i): string {
            $item = $row['item'];

            return sprintf(
                "[Sumber %d | %s | kategori: %s]\n%s",
                $i + 1,
                $item->judul,
                $item->kategori,
                $item->konten,
            );
        })->implode("\n\n");

        return "KONTEKS KORPUS ACUAN:\n{$context}\n\nPITAKON SISWA:\n{$question}";
    }

    /**
     * Jawaban fallback tanpa LLM.
     *
     * Dipakai hanya saat gateway gagal total. Teksnya potongan korpus apa
     * adanya, jadi diberi label eksplisit supaya siswa tidak membacanya
     * sebagai jawaban yang dirangkai untuk pertanyaannya.
     *
     * @param  Collection<int, array{item: Korpus, score: float}>  $docs
     * @return array{dijawab: bool, jawaban: string, sumber: array<int, array<string, ?string>>, skor_tertinggi: float}
     */
    private function fallback(Collection $docs): array
    {
        $kutipan = $docs
            ->map(fn (array $row): string => $row['item']->konten)
            ->implode("\n\n");

        return [
            'dijawab' => true,
            'jawaban' => "Asisten sedang tidak dapat menyusun jawaban. Berikut kutipan materi korpus yang paling mendekati pertanyaan Anda:\n\n".$kutipan,
            'sumber' => $this->sources($docs),
            'skor_tertinggi' => round((float) ($docs->first()['score'] ?? 0.0), 3),
        ];
    }

    /**
     * @param  Collection<int, array{item: Korpus, score: float}>  $docs
     * @return array<int, array<string, ?string>>
     */
    private function sources(Collection $docs): array
    {
        return $docs->map(fn (array $row): array => [
            'judul' => $row['item']->judul,
            'kategori' => $row['item']->kategori,
            'sumber' => $row['item']->sumber,
        ])->all();
    }

    /**
     * @return array{dijawab: bool, jawaban: string, sumber: array<int, mixed>, skor_tertinggi: float}
     */
    private function refuse(): array
    {
        return [
            'dijawab' => false,
            'jawaban' => self::REFUSAL_MESSAGE,
            'sumber' => [],
            'skor_tertinggi' => 0.0,
        ];
    }
}
