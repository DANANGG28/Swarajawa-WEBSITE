<?php

namespace Tests\Unit;

use App\Models\JawabanSiswa;
use App\Models\LevelMateri;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Topik;
use App\Services\QuizScoringService;
use App\Services\TopikCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopikCompletionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function buatTopikDenganSoal(string $nama, int $urutan, int $jumlahSoal): array
    {
        $topik = Topik::create([
            'nama' => $nama,
            'deskripsi' => 'Deskripsi '.$nama,
            'urutan' => $urutan,
        ]);

        $unit = LevelMateri::create([
            'topik_id' => $topik->id,
            'nama_materi' => 'Unit '.$nama,
            'deskripsi' => 'Unit deskripsi',
            'reward_exp' => 100,
            'urutan' => $urutan,
        ]);

        $soals = collect();
        for ($i = 1; $i <= $jumlahSoal; $i++) {
            $soals->push(Soal::create([
                'level_materi_id' => $unit->id,
                'tipe_soal' => Soal::TIPE_PILIHAN_GANDA,
                'pertanyaan' => "Soal {$i}",
                'opsi_jawaban' => [['label' => 'A', 'teks' => 'A']],
                'kunci_jawaban' => ['jawaban' => 'A'],
                'bobot_exp' => 10,
            ]));
        }

        return [$topik, $soals];
    }

    public function test_topik_tanpa_soal_tetap_locked(): void
    {
        [$topik] = $this->buatTopikDenganSoal('Topik Kosong', 1, 0);
        $siswa = Siswa::factory()->create();

        $result = app(TopikCompletionService::class)->evaluateForSiswa($siswa, $topik);

        $this->assertSame('anyar', $result['status']);
        $this->assertSame(0, $result['total_soal']);
        $this->assertSame(TopikCompletionService::CERT_LOCKED, $result['sertifikat']['status']);
        $this->assertFalse($result['sertifikat']['eligible']);
    }

    public function test_skor_di_bawah_batas_lulus_membuat_sertifikat_tetap_locked(): void
    {
        [$topik, $soals] = $this->buatTopikDenganSoal('Basa Saben Dina', 1, 2);
        $siswa = Siswa::factory()->create();

        JawabanSiswa::create([
            'siswa_id' => $siswa->id,
            'soal_id' => $soals[0]->id,
            'skor_tertinggi' => QuizScoringService::PASS_THRESHOLD,
            'exp_diberikan' => 7,
            'jumlah_percobaan' => 1,
        ]);

        JawabanSiswa::create([
            'siswa_id' => $siswa->id,
            'soal_id' => $soals[1]->id,
            'skor_tertinggi' => QuizScoringService::PASS_THRESHOLD - 1,
            'exp_diberikan' => 6,
            'jumlah_percobaan' => 1,
        ]);

        $result = app(TopikCompletionService::class)->evaluateForSiswa($siswa, $topik);

        $this->assertSame('berjalan', $result['status']);
        $this->assertSame(1, $result['lulus_count']);
        $this->assertSame(50, $result['persen']);
        $this->assertSame(TopikCompletionService::CERT_LOCKED, $result['sertifikat']['status']);
        $this->assertFalse($result['sertifikat']['eligible']);
    }

    public function test_lulus_semua_soal_tapi_profil_belum_lengkap_menghasilkan_profile_incomplete(): void
    {
        [$topik, $soals] = $this->buatTopikDenganSoal('Aksara Jawa', 1, 1);
        // NIS sengaja kosong (bukan placeholder 'G...'): kolom `nis` hanya
        // menerima 4-10 digit, dan siswa tanpa NIS inilah yang profilnya dinilai
        // belum lengkap.
        $siswa = Siswa::factory()->create([
            'nis' => null,
            'kelas' => null,
        ]);

        JawabanSiswa::create([
            'siswa_id' => $siswa->id,
            'soal_id' => $soals[0]->id,
            'skor_tertinggi' => 90,
            'exp_diberikan' => 9,
            'jumlah_percobaan' => 1,
        ]);

        $result = app(TopikCompletionService::class)->evaluateForSiswa($siswa, $topik);

        $this->assertSame('selesai', $result['status']);
        $this->assertSame(100, $result['persen']);
        $this->assertSame(TopikCompletionService::CERT_PROFILE_INCOMPLETE, $result['sertifikat']['status']);
        $this->assertFalse($result['sertifikat']['eligible']);
    }

    public function test_lulus_semua_soal_dan_profil_lengkap_membuka_sertifikat(): void
    {
        [$topik, $soals] = $this->buatTopikDenganSoal('Unggah-Ungguh', 1, 2);
        $siswa = Siswa::factory()->create([
            'nis' => '20260011',
            'kelas' => '7A',
        ]);

        foreach ($soals as $soal) {
            JawabanSiswa::create([
                'siswa_id' => $siswa->id,
                'soal_id' => $soal->id,
                'skor_tertinggi' => 85,
                'exp_diberikan' => 8,
                'jumlah_percobaan' => 1,
            ]);
        }

        $result = app(TopikCompletionService::class)->evaluateForSiswa($siswa, $topik);

        $this->assertSame('selesai', $result['status']);
        $this->assertSame(85, $result['rata_skor']);
        $this->assertSame(TopikCompletionService::CERT_UNLOCKED, $result['sertifikat']['status']);
        $this->assertTrue($result['sertifikat']['eligible']);
        $this->assertNotNull($result['sertifikat']['download_url']);
        $this->assertNotNull($result['sertifikat']['web_download_url']);
    }
}
