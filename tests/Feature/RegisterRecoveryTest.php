<?php

namespace Tests\Feature;

use App\Models\LevelMateri;
use App\Models\Siswa;
use App\Services\ProgresService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RegisterRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_provisioning_rolls_back_the_siswa_row(): void
    {
        LevelMateri::create(['nama_materi' => 'Dasar', 'reward_exp' => 100, 'urutan' => 1]);

        $this->instance(ProgresService::class, new class
        {
            public function initialize(Siswa $siswa): void
            {
                throw new RuntimeException('progres gagal');
            }
        });

        $this->postJson('/api/auth/siswa/register', [
            'nis' => '1234567890',
            'nama_lengkap' => 'Siswa Anyar',
            'jenis_kelamin' => 'L',
            'kelas' => '7A',
            'email' => 'anyar@sinaujowo.test',
            'password' => 'password',
        ])->assertStatus(500);

        $this->assertDatabaseCount('siswa', 0);
        $this->assertDatabaseCount('exp', 0);
        $this->assertDatabaseCount('strek', 0);
    }

    public function test_register_succeeds_and_seeds_progres(): void
    {
        LevelMateri::create(['nama_materi' => 'Dasar', 'reward_exp' => 100, 'urutan' => 1]);

        $this->postJson('/api/auth/siswa/register', [
            'nis' => '1234567890',
            'nama_lengkap' => 'Siswa Anyar',
            'jenis_kelamin' => 'L',
            'kelas' => '7A',
            'email' => 'anyar@sinaujowo.test',
            'password' => 'password',
        ])->assertCreated();

        $this->assertDatabaseCount('siswa', 1);
        $this->assertDatabaseHas('progres_siswa', ['status' => 'berjalan']);
    }
}
