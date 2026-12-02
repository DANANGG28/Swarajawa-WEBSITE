<?php

namespace Tests\Feature;

use App\Models\JawabanSiswa;
use App\Models\LevelMateri;
use App\Models\SertifikatSiswa;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Topik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SertifikatFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{topik: Topik, unit: LevelMateri, soals: Collection<int, Soal>}
     */
    private function seedTopik(string $nama, int $urutan, int $jumlahSoal = 2): array
    {
        $topik = Topik::create([
            'nama' => $nama,
            'deskripsi' => 'Materi '.$nama,
            'urutan' => $urutan,
        ]);

        $unit = LevelMateri::create([
            'topik_id' => $topik->id,
            'nama_materi' => 'Unit '.$nama,
            'deskripsi' => 'Unit 1',
            'reward_exp' => 100,
            'urutan' => $urutan,
        ]);

        $soals = collect();
        for ($i = 1; $i <= $jumlahSoal; $i++) {
            $soals->push(Soal::create([
                'level_materi_id' => $unit->id,
                'tipe_soal' => Soal::TIPE_PILIHAN_GANDA,
                'pertanyaan' => "Soal {$i} {$nama}",
                'opsi_jawaban' => [['label' => 'A', 'teks' => 'A']],
                'kunci_jawaban' => ['jawaban' => 'A'],
                'bobot_exp' => 10,
            ]));
        }

        return compact('topik', 'unit', 'soals');
    }

    private function luluskanTopik(Siswa $siswa, array $seeded, int $skor = 90): void
    {
        foreach ($seeded['soals'] as $soal) {
            JawabanSiswa::create([
                'siswa_id' => $siswa->id,
                'soal_id' => $soal->id,
                'skor_tertinggi' => $skor,
                'exp_diberikan' => 10,
                'jumlah_percobaan' => 1,
            ]);
        }
    }

    public function test_web_dan_api_menolak_unduhan_jika_kuis_belum_lulus(): void
    {
        $seeded = $this->seedTopik('Basa Saben Dina', 1, 2);
        $siswa = Siswa::factory()->create(['nis' => '20260001', 'kelas' => '7A']);

        // Hanya 1 dari 2 soal yang dikerjakan -> belum lulus topik.
        JawabanSiswa::create([
            'siswa_id' => $siswa->id,
            'soal_id' => $seeded['soals'][0]->id,
            'skor_tertinggi' => 100,
            'exp_diberikan' => 10,
            'jumlah_percobaan' => 1,
        ]);

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik'))
            ->assertOk()
            ->assertSee('Download Sertifikat (Terkunci)');

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik.sertifikat', $seeded['topik']))
            ->assertRedirect(route('siswa.topik'))
            ->assertSessionHas('error');

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik.sertifikat.download', $seeded['topik']))
            ->assertRedirect(route('siswa.topik'))
            ->assertSessionHas('error');

        $token = $siswa->createToken('flutter-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertForbidden()
            ->assertJsonPath('reason', 'locked');

        $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat/download')
            ->assertForbidden();
    }

    public function test_mengembalikan_422_dan_arahkan_lengkapi_profil_jika_nis_atau_kelas_belum_valid(): void
    {
        $seeded = $this->seedTopik('Aksara Nglegena', 1, 1);
        $siswa = Siswa::factory()->create([
            'nis' => null,
            'kelas' => null,
        ]);

        $this->luluskanTopik($siswa, $seeded, 88);

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik'))
            ->assertOk()
            ->assertSee('Lengkapi NIS &amp; Kelas untuk Unduh Sertifikat', false);

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik.sertifikat', $seeded['topik']))
            ->assertRedirect(route('siswa.profil.data'))
            ->assertSessionHas('error');

        $token = $siswa->createToken('flutter-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertStatus(422)
            ->assertJsonPath('reason', 'profile_incomplete');
    }

    public function test_siswa_lulus_bisa_unduh_pdf_web_dan_api_tanpa_menumpuk_file_di_server(): void
    {
        $topik1 = $this->seedTopik('Basa Saben Dina', 1, 2);
        $topik2 = $this->seedTopik('Aksara Jawa', 2, 2);
        $siswa = Siswa::factory()->create([
            'nama_lengkap' => 'Siti Rahayu',
            'nis' => '20260123',
            'kelas' => '7B',
        ]);

        $this->luluskanTopik($siswa, $topik1, 95);
        $this->luluskanTopik($siswa, $topik2, 85);

        $beforePdfFiles = collect(File::allFiles(storage_path()))
            ->merge(File::allFiles(public_path()))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'pdf')
            ->count();

        // 1. Halaman Pilih Topik menampilkan tombol ke halaman pratinjau & unduh sertifikat.
        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik'))
            ->assertOk()
            ->assertSee('Lihat &amp; Download Sertifikat', false)
            ->assertSee(route('siswa.topik.sertifikat', $topik1['topik']), false);

        // 2. Halaman ucapan selamat & pratinjau sertifikat tampil sebelum download PDF.
        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik.sertifikat', $topik1['topik']))
            ->assertOk()
            ->assertSee('Selamat, Siti Rahayu!')
            ->assertSee('Basa Saben Dina')
            ->assertSee('Download Sertifikat (PDF)')
            ->assertSee(route('siswa.topik.sertifikat.download', $topik1['topik']), false);

        // 3. Download PDF Topik 1 via Web.
        $webResp1 = $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik.sertifikat.download', $topik1['topik']));

        $webResp1->assertOk();
        $webResp1->assertHeader('Content-Type', 'application/pdf');
        $content1 = $webResp1->getContent();
        $this->assertStringStartsWith('%PDF-', $content1);
        $disposition1 = (string) $webResp1->headers->get('Content-Disposition');
        $this->assertStringContainsString('basa-saben-dina.pdf', $disposition1);

        // 3. Download PDF Topik 2 via Flutter Bearer API -> file baru dengan nama berbeda & snapshot baru.
        $token = $siswa->createToken('flutter-mobile')->plainTextToken;

        $apiResp2 = $this->withToken($token)
            ->get('/api/topik/'.$topik2['topik']->id.'/sertifikat/download');

        $apiResp2->assertOk();
        $apiResp2->assertHeader('Content-Type', 'application/pdf');
        $content2 = $apiResp2->getContent();
        $this->assertStringStartsWith('%PDF-', $content2);
        $disposition2 = (string) $apiResp2->headers->get('Content-Disposition');
        $this->assertStringContainsString('aksara-jawa.pdf', $disposition2);
        $this->assertNotSame($disposition1, $disposition2);

        // 4. Pastikan tidak ada file .pdf maupun direktori temp render yang tertinggal di server.
        $afterPdfFiles = collect(File::allFiles(storage_path()))
            ->merge(File::allFiles(public_path()))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'pdf')
            ->count();
        $this->assertSame($beforePdfFiles, $afterPdfFiles);
        $this->assertSame([], glob(sys_get_temp_dir().'/sinau-dompdf-*') ?: []);

        // 5. Pastikan list API /api/topik & /api/sertifikat konsisten dan tanpa guru pengampu.
        $this->withToken($token)
            ->getJson('/api/topik')
            ->assertOk()
            ->assertJsonPath('data.0.sertifikat.status', 'unlocked')
            ->assertJsonPath('data.0.sertifikat.sudah_terbit', true)
            ->assertJsonPath('data.1.sertifikat.sudah_terbit', true);

        $this->withToken($token)
            ->getJson('/api/sertifikat')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.penerbit', 'SINAU APP');
    }

    public function test_sertifikat_idempoten_selama_soal_tidak_berubah(): void
    {
        $seeded = $this->seedTopik('Sastra Jawa', 1, 1);
        $siswa = Siswa::factory()->create(['nis' => '20260777', 'kelas' => '8A']);
        $this->luluskanTopik($siswa, $seeded, 100);

        $token = $siswa->createToken('flutter')->plainTextToken;

        $first = $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertOk()
            ->json('data');

        $second = $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertOk()
            ->json('data');

        $this->assertSame($first['nomor_sertifikat'], $second['nomor_sertifikat']);
        $this->assertSame($first['kode_verifikasi'], $second['kode_verifikasi']);
        $this->assertSame(1, $second['total_soal']);
        $this->assertSame(100, $second['rata_skor']);
        $this->assertDatabaseCount('sertifikat_siswa', 1);
    }

    public function test_soal_baru_mengunci_ulang_sertifikat_lalu_terbit_versi_baru_setelah_lulus(): void
    {
        $seeded = $this->seedTopik('Sastra Jawa', 1, 2);
        $siswa = Siswa::factory()->create(['nis' => '20260777', 'kelas' => '8A']);
        $this->luluskanTopik($siswa, $seeded, 100);

        $token = $siswa->createToken('flutter')->plainTextToken;

        $first = $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertOk()
            ->json('data');

        // Guru menambahkan soal baru setelah sertifikat terbit.
        $soalBaru = Soal::create([
            'level_materi_id' => $seeded['unit']->id,
            'tipe_soal' => Soal::TIPE_PILIHAN_GANDA,
            'pertanyaan' => 'Soal susulan?',
            'opsi_jawaban' => [['label' => 'A', 'teks' => 'A']],
            'kunci_jawaban' => ['jawaban' => 'A'],
            'bobot_exp' => 10,
        ]);

        // Tombol kembali terkunci & sertifikat lama tidak lagi dianggap terbit.
        $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertForbidden()
            ->assertJsonPath('reason', 'locked')
            ->assertJsonPath('perlu_terbit_ulang', true);

        $this->withToken($token)
            ->getJson('/api/topik')
            ->assertOk()
            ->assertJsonPath('data.0.sertifikat.status', 'locked')
            ->assertJsonPath('data.0.sertifikat.sudah_terbit', false)
            ->assertJsonPath('data.0.sertifikat.perlu_terbit_ulang', true)
            ->assertJsonPath('data.0.sertifikat.nomor_sertifikat', null);

        $this->actingAs($siswa, 'siswa')
            ->get(route('siswa.topik'))
            ->assertOk()
            ->assertSee('Download Sertifikat (Terkunci)');

        // Sertifikat lama tetap tersimpan sebagai riwayat dan masih bisa
        // diverifikasi publik, walau sudah tidak dipakai sebagai sertifikat aktif.
        $lama = SertifikatSiswa::where('kode_verifikasi', $first['kode_verifikasi'])->firstOrFail();
        $this->get(route('sertifikat.cek', ['kode' => $lama->kode_verifikasi]))
            ->assertOk()
            ->assertSee('Sertifikat Asli &amp; Terdaftar', false);

        // Setelah soal baru diluluskan, sertifikat versi baru diterbitkan.
        JawabanSiswa::create([
            'siswa_id' => $siswa->id,
            'soal_id' => $soalBaru->id,
            'skor_tertinggi' => 100,
            'exp_diberikan' => 10,
            'jumlah_percobaan' => 1,
        ]);

        $baru = $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertOk()
            ->json('data');

        $this->assertNotSame($first['nomor_sertifikat'], $baru['nomor_sertifikat']);
        $this->assertNotSame($first['kode_verifikasi'], $baru['kode_verifikasi']);
        $this->assertSame(3, $baru['total_soal']);
        $this->assertDatabaseCount('sertifikat_siswa', 2);
        $this->assertSame(1, SertifikatSiswa::where('berlaku', true)->count());
        $this->assertFalse($lama->fresh()->berlaku);
    }

    public function test_landing_menampilkan_hamburger_mobile_dan_tombol_verifikasi_sertifikat(): void
    {
        $landing = $this->get('/')
            ->assertOk()
            ->assertSee('Mulai Belajar Gratis')
            ->assertSee('id="mobile-menu-btn"', false)
            ->assertSee('id="mobile-menu"', false)
            ->assertSee('Verifikasi Sertifikat')
            ->assertSee(route('sertifikat.cek'), false);

        $cek = $this->get(route('sertifikat.cek'))
            ->assertOk()
            ->assertSee('id="mobile-menu-btn"', false)
            ->assertSee('id="mobile-menu"', false);

        foreach ([$landing->getContent(), $cek->getContent()] as $html) {
            preg_match('/<header id="site-header"[\s\S]*?<\/header>/', $html, $matches);
            $headerHtml = $matches[0] ?? '';
            $this->assertNotSame('', $headerHtml);
            $this->assertStringContainsString('Bahasa &amp; Budaya Jawa', $headerHtml);
            $this->assertStringNotContainsString('#fitur', $headerHtml);
            $this->assertStringNotContainsString('#aksara-explorer', $headerHtml);
            $this->assertStringNotContainsString('#alur', $headerHtml);
        }
    }

    public function test_halaman_verifikasi_sertifikat_cek_nomor_dan_uuid_sertifikat(): void
    {
        $seeded = $this->seedTopik('Paribasan', 1, 1);
        $siswa = Siswa::factory()->create([
            'nama_lengkap' => 'Budi Santoso',
            'nis' => '20260999',
            'kelas' => '9C',
        ]);
        $this->luluskanTopik($siswa, $seeded, 90);

        $token = $siswa->createToken('flutter')->plainTextToken;
        $data = $this->withToken($token)
            ->getJson('/api/topik/'.$seeded['topik']->id.'/sertifikat')
            ->assertOk()
            ->json('data');

        $sertifikat = SertifikatSiswa::where('kode_verifikasi', $data['kode_verifikasi'])->firstOrFail();

        $this->get(route('sertifikat.cek'))
            ->assertOk()
            ->assertSee('Verifikasi Sertifikat SINAU APP');

        // Pencarian dengan nomor sertifikat (huruf kecil tetap terbaca)
        $respNomor = $this->get(route('sertifikat.cek', ['kode' => strtolower($sertifikat->nomor_sertifikat)]))
            ->assertOk()
            ->assertSee('Sertifikat Asli &amp; Terdaftar', false)
            ->assertSee($sertifikat->nomor_sertifikat)
            ->assertSee('Budi Santoso')
            ->assertSee('Bagian 1: Paribasan');

        preg_match('/<main[\s\S]*?<\/main>/', $respNomor->getContent(), $mainMatches);
        $this->assertNotSame('', $mainMatches[0] ?? '');
        $this->assertStringNotContainsString('—', $mainMatches[0]);
        $this->assertStringNotContainsString('&mdash;', $mainMatches[0]);

        // Pencarian dengan UUID kode verifikasi
        $this->get(route('sertifikat.cek', ['kode' => $sertifikat->kode_verifikasi]))
            ->assertOk()
            ->assertSee('Sertifikat Asli &amp; Terdaftar', false)
            ->assertSee('Budi Santoso');

        // Nomor tidak terdaftar -> pesan tidak ditemukan
        $this->get(route('sertifikat.cek', ['kode' => 'SINAU/9999/T99/99999']))
            ->assertOk()
            ->assertSee('Sertifikat Tidak Ditemukan');
    }
}
