# Panduan Eksekusi: Korpus RAG Sinau (Berbasis File)

Dokumen ini adalah instruksi kerja untuk AI/developer yang akan mengeksekusi pembangunan korpus RAG untuk chatbot Sinau (aplikasi belajar bahasa & budaya Jawa). Baca seluruh dokumen sebelum mulai eksekusi.

## Konteks Proyek

Sinau adalah aplikasi mobile + website (Laravel + PostgreSQL untuk backend, Flutter untuk mobile) untuk siswa SMP/SMA belajar bahasa dan budaya Jawa. Chatbot RAG yang dibangun harus **guardrailed** — hanya menjawab dalam lingkup bahasa/budaya Jawa, menolak dengan sopan pertanyaan di luar topik.

Codebase RAG sudah ada dan JANGAN dibuat ulang dari nol:
- `app/Models/Korpus.php`
- `database/migrations/2026_01_01_001200_create_korpus_table.php`
- `app/Services/Ai/RagService.php` (sudah ada guardrail keyword similarity & refusal)
- `database/seeders/KorpusSeeder.php`
- Endpoint `POST /api/chat`

## Keputusan Arsitektur (SUDAH FINAL — jangan diubah tanpa konfirmasi user)

**Korpus disimpan di tabel `korpus` PostgreSQL dengan kolom vektor `embedding` (pgvector).** Retrieval semantik memakai kemiripan kosinus `gemini/gemini-embedding-2` lewat gateway `https://ai.sinau-app.my.id/v1`; retrieval kata kunci + sinonim tetap dipakai sebagai fallback saat API embedding tidak tersedia atau tidak ada baris ber-embedding.

- Lokasi data mentah tetap file JSON di `storage/app/corpus/`, di-seed oleh `KorpusSeeder`.
- Vektor diisi oleh `php artisan korpus:embed` (`--force` untuk menimpa yang lama).
- `pgvector` wajib ada di image PostgreSQL (`pgvector/pgvector:*`). Bila ekstensi tidak tersedia, kolom otomatis jatuh ke `json` dan kosinus dihitung di PHP — migrasi tidak gagal, hanya lebih lambat.
- Dimensi vektor mengikuti `AI_EMBEDDING_DIMENSION`; respons API dengan dimensi berbeda ditolak agar insert tidak gagal.

**Wikipedia Basa Jawa (materi budaya) TIDAK dikerjakan di tahap ini.** Fokus dulu ke 2 sumber dataset di bawah. Materi budaya dari Wikipedia menyusul di iterasi berikutnya (butuh proses kurasi judul artikel secara manual dulu — belum siap).

## Sumber Dataset yang Dikerjakan Sekarang

### 1. JavaneseHonorifics/Unggah-Ungguh (Utama)
- Link: https://huggingface.co/datasets/JavaneseHonorifics/Unggah-Ungguh
- Lisensi: **CC-BY-NC 4.0** (non-komersial — wajib dicantumkan sebagai atribusi sumber, jangan dihapus)
- Dua subset yang harus diambil:
  - `translation` (~4.024 baris): kolom `index`, `label` (0=Ngoko, 1=Ngoko Alus, 2=Krama, 3=Krama Alus), `javanese_sentence`, `group`, `indonesian_sentence`, `english_sentence`
  - `conversation` (80 baris): kolom `index`, `role_a`, `role_b`, `context`, `a_utterance`, `a_utterance_category`, `b_utterance`, `b_utterance_category`
- File tersedia di tab "Files and versions" dataset tsb dalam format CSV/Parquet.

### 2. NgokoKrama (Pelengkap)
- 1.000 pasang kalimat Indonesia ↔ Jawa Krama.
- **PENTING**: link dataset ini belum dikonfirmasi persis (user hanya menyebut nama dataset dan domain huggingface.co/datasets tanpa path lengkap). Sebelum eksekusi bagian ini, cari dataset ini di Hugging Face dengan kata kunci "NgokoKrama" atau "Ngoko Krama Indonesian Javanese", verifikasi nama repo persis, lisensinya, dan struktur kolomnya. Jangan menebak nama file/kolom.

### 3. afrizalha/Gatra-1-Javanese (Opsional — kerjakan setelah #1 dan #2 selesai)
- Link: https://huggingface.co/datasets/afrizalha/Gatra-1-Javanese
- QA Krama sintetis terkurasi. Cek struktur kolom aktual di halaman dataset sebelum mapping ke skema korpus (kemungkinan besar formatnya question-answer, beda struktur dari dua dataset di atas — jangan asumsikan sama).

### Dataset yang DILARANG dipakai
- **Baoesastra Djawa** — dilarang karena hak cipta masih berlaku (70 tahun pasca wafat penulis). Jangan gunakan dalam bentuk apa pun, termasuk sebagai referensi tidak langsung.

## Format File Korpus (Target Output)

Simpan hasil olahan sebagai file JSON per kategori di `storage/app/corpus/`, bukan sebagai satu file raksasa:

```
storage/app/corpus/
├── unggah-ungguh-translation.json
├── unggah-ungguh-conversation.json
└── ngoko-krama.json
```

Setiap file berisi array of object dengan skema yang **harus mengikuti kolom `$fillable` di `app/Models/Korpus.php` yang sudah ada** — jangan membuat skema baru. Buka file model tersebut terlebih dahulu untuk memastikan nama kolom persis (kemungkinan `judul`, `kategori`, `konten`, `sumber` berdasarkan konteks PRD, tapi WAJIB diverifikasi ke file asli sebelum mapping, karena nama kolom yang salah akan membuat seeder gagal insert).

Contoh struktur (sesuaikan nama key persis dengan `$fillable`):

```json
[
  {
    "judul": "Ngoko - Kowe mangan apa dina iki?",
    "kategori": "unggah-ungguh-translation",
    "konten": "Kalimat Jawa (Ngoko): \"Kowe mangan apa dina iki?\" | Bahasa Indonesia: \"Kamu makan apa hari ini?\" | English: \"What did you eat today?\"",
    "sumber": "JavaneseHonorifics/Unggah-Ungguh (CC-BY-NC 4.0) — https://huggingface.co/datasets/JavaneseHonorifics/Unggah-Ungguh"
  }
]
```

Untuk subset `conversation`, gabungkan context + kedua utterance jadi satu `konten` per baris (bukan dipecah jadi 2 entry terpisah), supaya konteks percakapan tidak hilang saat di-retrieve:

```json
{
  "judul": "Percakapan Guru-Murid: menanyakan makanan",
  "kategori": "unggah-ungguh-conversation",
  "konten": "Konteks: Guru bertanya ke murid soal makanan hari ini (guru berstatus lebih tinggi). Guru: \"Kowe mangan apa dina iki?\" (Ngoko). Murid: \"Kula nedha pecel dinten puniki.\" (Krama).",
  "sumber": "JavaneseHonorifics/Unggah-Ungguh (CC-BY-NC 4.0)"
}
```

## Langkah Eksekusi

1. **Verifikasi skema `Korpus` model dan migration terlebih dahulu.** Buka `app/Models/Korpus.php` dan migration-nya, catat nama kolom persis dan tipe datanya (string/text, ada limit panjang atau tidak).

2. **Download dataset.** Ambil file CSV/Parquet dari halaman Hugging Face masing-masing dataset (lihat link di atas). Untuk NgokoKrama, cari dulu repo yang benar sebelum download.

3. **Tulis script konversi** (boleh PHP artisan command sekali pakai, atau Python, sesuaikan mana yang lebih cepat dikerjakan) yang membaca CSV mentah dan mengubahnya ke format JSON sesuai skema di atas. Simpan hasilnya ke `storage/app/corpus/`.

4. **Update `KorpusSeeder.php`** supaya membaca file-file JSON tersebut dan insert ke tabel, alih-alih hardcode array data langsung di file seeder. Pola:
   ```php
   public function run(): void
   {
       $files = [
           'unggah-ungguh-translation.json',
           'unggah-ungguh-conversation.json',
           'ngoko-krama.json',
       ];

       foreach ($files as $file) {
           $path = storage_path("app/corpus/{$file}");
           if (!file_exists($path)) {
               continue; // lewati kalau file belum ada, jangan error
           }
           $rows = json_decode(file_get_contents($path), true);
           foreach ($rows as $row) {
               Korpus::create($row);
           }
       }
   }
   ```

5. **Jalankan seeder**: `php artisan db:seed --class=KorpusSeeder`

6. **Verifikasi `RagService.php` tidak perlu diubah** kalau guardrail keyword similarity-nya sudah generic (bekerja di atas kolom `konten` apa pun isinya). Kalau ternyata `RagService` punya asumsi kaku soal format data lama, sesuaikan seperlunya — tapi jangan ubah logic guardrail/refusal yang sudah ada tanpa alasan kuat.

7. **Jalankan test**: `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=RagServiceTest`

8. **Cek manual via endpoint** `POST /api/chat` dengan beberapa pertanyaan uji:
   - Pertanyaan dalam lingkup (contoh: "Bedanya Ngoko sama Krama apa?", "Kalau ke guru pakai bahasa apa?") — harus dapat jawaban relevan dari korpus.
   - Pertanyaan di luar lingkup (contoh: "Siapa presiden Indonesia?") — harus ditolak sopan oleh guardrail.

## Konfigurasi AI Provider & Keamanan API Key

Model yang dipakai: **Gemini 3 Flash** (`ag/gemini-3-flash`), diakses lewat gateway OpenAI-compatible `https://ai.sinau-app.my.id/v1` (default di `config/ai.php`). Endpoint yang sama dipakai chatbot RAG, Latihan Ngomong, dan Voice Tutor.

### Penyimpanan key

1. **Jangan pernah hardcode API key di kode** (termasuk di `RagService.php`, config file yang di-commit, atau di `KorpusSeeder.php`). Semua key wajib lewat `.env`.

2. Tambahkan ke `.env` (jangan commit file ini — pastikan `.env` ada di `.gitignore`):
   ```
   AI_PROVIDER_BASE_URL=https://ai.sinau-app.my.id/v1
   AI_PROVIDER_API_KEY=isi-key-di-sini
   AI_PROVIDER_MODEL=ag/gemini-3-flash
   AI_PROVIDER_FALLBACK_MODELS=gemini/gemini-3.5-flash-lite
   ```

3. Buat file config terpisah `config/ai.php` (jangan taruh langsung `env()` di service class — best practice Laravel supaya bisa di-cache dengan `config:cache`):
   ```php
   return [
       'base_url' => env('AI_PROVIDER_BASE_URL', 'https://ai.sinau-app.my.id/v1'),
       'api_key' => env('AI_PROVIDER_API_KEY'),
       'model' => env('AI_PROVIDER_MODEL', 'ag/gemini-3-flash'),
       'fallback_models' => ['gemini/gemini-3.5-flash-lite'],
   ];
   ```

4. Di `RagService.php`, ambil dari config, bukan `env()` langsung:
   ```php
   $response = Http::withHeaders([
       'Authorization' => 'Bearer ' . config('ai.api_key'),
   ])->timeout(30)->post(config('ai.base_url') . '/chat/completions', [
       'model' => config('ai.model'),
       'messages' => $messages,
   ]);
   ```

5. Sediakan `.env.example` dengan key **kosong** (`AI_PROVIDER_API_KEY=`) supaya anggota tim tahu variabel apa yang perlu diisi, tanpa expose key asli di repo.

### Catatan endpoint gateway

Base URL default sekarang `https://ai.sinau-app.my.id/v1`, bukan `localhost`, jadi chatbot dan Voice Tutor tidak bergantung pada proxy lokal di mesin developer.

- Gateway ini **streaming secara default**. Request chat wajib mengirim `stream: false` **dan** `Accept: application/json`; tanpa keduanya respons berupa SSE (`data: {...}`) sehingga `choices.0.message.content` bernilai `null` dan service diam-diam jatuh ke fallback. Ini ditangani `App\Services\Ai\ChatClient`.
- Endpoint `/v1/embeddings` menerima field `dimensions` (OpenAI-compatible), bukan `output_dimensionality` milik Gemini native.
- Gateway mempensiunkan id model tanpa pemberitahuan: id lama dibalas `404 Requested entity was not found` atau HTTP 200 berisi kalimat "no longer available", dan kuota habis dibalas `429`. Dua-duanya tidak melempar exception, jadi `ChatClient` wajib menyaringnya lalu mencoba `fallback_models`. Tanpa itu, `RagService` menerima `null` dan menyajikan potongan korpus mentah sebagai jawaban — gejalanya jawaban tidak nyambung dengan pertanyaan.
- Endpoint audio transkripsi belum tersedia di gateway (`No credentials for provider: groq`), jadi STT memanggil vendor langsung. Urutan provider diatur `STT_DRIVER` (default `elevenlabs`): ElevenLabs Scribe akurat untuk `jav`, Groq Whisper hanya cadangan karena sering salah kosakata Jawa ("nyuwun" → "nyewon", "becik ketitik" → "becek ke titik"). Provider yang gagal otomatis jatuh ke provider lain yang punya kredensial.
- Bila gateway chat tidak bisa dijangkau sama sekali (DNS/refused/timeout), `ChatClient` memakai Groq chat (`GROQ_CHAT_MODEL`, default `qwen/qwen3.8-27b`) sebagai cadangan. Galat HTTP dari gateway yang hidup tidak dialihkan, supaya kegagalan model tetap terlihat.
- Jangan expose API key gateway di kode atau config yang ter-commit; key tetap dari `.env`.
- Log request tidak boleh mencatat header `Authorization` — cek dan redact bila ada logging aktif.

### Guardrail tambahan terkait biaya

Karena ini chatbot untuk siswa SMP/SMA yang berpotensi dipakai banyak orang saat demo, tambahkan rate limiting sederhana di endpoint `POST /api/chat` (misal pakai `throttle` middleware bawaan Laravel) supaya tidak ada penyalahgunaan yang menghabiskan kuota API key secara tidak sengaja.

## Yang TIDAK boleh dilakukan tanpa konfirmasi user

- Jangan menghapus fallback retrieval kata kunci/sinonim — jalur itu dipakai saat embedding tidak tersedia.
- Jangan menambahkan Wikipedia Basa Jawa — di luar scope tahap ini.
- Jangan mengubah skema kolom `Korpus` model/migration yang sudah ada tanpa migrasi baru.
- Jangan menebak nama repo/kolom dataset NgokoKrama — cari dan verifikasi dulu.
- Jangan gunakan Baoesastra Djawa dalam bentuk apa pun.
- Jangan hardcode API key AI provider di mana pun di kode atau config yang ter-commit ke git.
