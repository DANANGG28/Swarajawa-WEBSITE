<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Superadmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KelasFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_menyediakan_kelas_awal_dan_kelas_lama_siswa(): void
    {
        $this->assertDatabaseHas('kelas', ['nama' => '7A']);
        $this->assertDatabaseHas('kelas', ['nama' => '9A']);

        // Kelas yang hanya dipakai siswa (di luar daftar awal) ikut dipindahkan.
        $this->assertDatabaseCount('kelas', 6);

        $this->assertSame(['7A', '7B', '7C', '8A', '8B', '9A'], Kelas::daftarNama());
    }

    public function test_superadmin_dapat_menambah_mengubah_dan_menghapus_kelas(): void
    {
        $admin = Superadmin::factory()->create();

        $this->actingAs($admin, 'superadmin')->get('/superadmin/kelas')
            ->assertOk()
            ->assertSee('Manajemen Kelas');

        $this->actingAs($admin, 'superadmin')->post('/superadmin/kelas', ['nama' => '10a'])
            ->assertRedirect(route('superadmin.kelas'));

        // Nama selalu disimpan dalam bentuk baku.
        $kelas = Kelas::where('nama', '10A')->firstOrFail();

        $this->actingAs($admin, 'superadmin')->get('/superadmin/kelas/'.$kelas->id.'/edit')->assertOk();

        $this->actingAs($admin, 'superadmin')->put('/superadmin/kelas/'.$kelas->id, ['nama' => '10B'])
            ->assertRedirect(route('superadmin.kelas'));

        $this->assertDatabaseHas('kelas', ['id' => $kelas->id, 'nama' => '10B']);

        $this->actingAs($admin, 'superadmin')->delete('/superadmin/kelas/'.$kelas->id)->assertRedirect();

        $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    }

    public function test_nama_kelas_harus_berformat_tingkat_dan_rombel(): void
    {
        $admin = Superadmin::factory()->create();

        foreach (['10', 'A', '10A1', '100A', '10-AB', ''] as $nama) {
            $this->actingAs($admin, 'superadmin')->post('/superadmin/kelas', ['nama' => $nama])
                ->assertSessionHasErrors('nama');
        }

        $this->assertDatabaseCount('kelas', 6);
    }

    public function test_nama_kelas_harus_unik_tanpa_membedakan_huruf_besar_kecil(): void
    {
        $admin = Superadmin::factory()->create();

        $this->actingAs($admin, 'superadmin')->post('/superadmin/kelas', ['nama' => '7a'])
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('kelas', 6);
    }

    public function test_kelas_yang_masih_dipakai_siswa_tidak_bisa_dihapus(): void
    {
        $admin = Superadmin::factory()->create();
        Siswa::factory()->create(['kelas' => '7A']);

        $kelas = Kelas::where('nama', '7A')->firstOrFail();

        $this->actingAs($admin, 'superadmin')->delete('/superadmin/kelas/'.$kelas->id)
            ->assertRedirect(route('superadmin.kelas'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kelas', ['id' => $kelas->id]);
    }

    public function test_ganti_nama_kelas_ikut_memperbarui_siswa(): void
    {
        $admin = Superadmin::factory()->create();
        $siswa = Siswa::factory()->create(['kelas' => '7A']);

        $kelas = Kelas::where('nama', '7A')->firstOrFail();

        $this->actingAs($admin, 'superadmin')->put('/superadmin/kelas/'.$kelas->id, ['nama' => '7Z'])
            ->assertRedirect(route('superadmin.kelas'));

        $this->assertSame('7Z', $siswa->fresh()->kelas);
    }

    public function test_guru_dari_kelas_lama_tetap_terdaftar_setelah_rename(): void
    {
        $admin = Superadmin::factory()->create();
        $guru = Guru::factory()->create();
        $siswa = Siswa::factory()->create(['kelas' => '7A']);

        $guru->siswa()->attach($siswa->id, ['kelas' => '7A', 'mata_pelajaran' => 'Bahasa Jawa']);

        $kelas = Kelas::where('nama', '7A')->firstOrFail();

        $this->actingAs($admin, 'superadmin')->put('/superadmin/kelas/'.$kelas->id, ['nama' => '7Z'])
            ->assertRedirect(route('superadmin.kelas'));

        // Pivot guru–siswa menyimpan nama kelas, jadi rename harus ikut.
        $this->assertSame(
            1,
            DB::table('guru_siswa')
                ->where('siswa_id', $siswa->id)
                ->where('kelas', '7Z')
                ->count(),
        );
    }

    public function test_guru_tidak_bisa_mengelola_kelas(): void
    {
        $this->actingAs(Guru::factory()->create(), 'guru')
            ->get('/superadmin/kelas')
            ->assertForbidden();
    }

    public function test_dropdown_kelas_siswa_memakai_daftar_dari_tabel_kelas(): void
    {
        $admin = Superadmin::factory()->create();
        Kelas::create(['nama' => '10A']);

        $this->actingAs($admin, 'superadmin')->get('/superadmin/siswa/tambah')
            ->assertOk()
            ->assertSee('value="10A"', false);

        $this->get('/daftar')->assertOk()->assertSee('value="10A"', false);
    }

    public function test_siswa_hanya_boleh_memilih_kelas_yang_terdaftar(): void
    {
        $this->post('/daftar', [
            'nis' => '12345678',
            'nama_lengkap' => 'Siswa Kelas',
            'jenis_kelamin' => 'L',
            'kelas' => '99Z',
            'email' => 'kelas@test.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('kelas');

        $this->assertDatabaseMissing('siswa', ['email' => 'kelas@test.test']);

        // Kelas valid tersimpan dalam bentuk baku.
        $this->post('/daftar', [
            'nis' => '12345679',
            'nama_lengkap' => 'Siswa Kelas Baku',
            'jenis_kelamin' => 'P',
            'kelas' => '8b',
            'email' => 'kelasbaku@test.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('siswa.dashboard'));

        $this->assertDatabaseHas('siswa', ['email' => 'kelasbaku@test.test', 'kelas' => '8B']);
    }

    public function test_profil_siswa_memakai_daftar_kelas_dan_menolak_kelas_tak_terdaftar(): void
    {
        $siswa = Siswa::factory()->create(['nama_lengkap' => 'Siswa Kelas', 'kelas' => '7A']);
        $siswa->exp()->create(['total_exp' => 0]);
        $siswa->strek()->create(['current_streak' => 0, 'highest_streak' => 0]);

        $this->actingAs($siswa, 'siswa')->get('/profil/data')
            ->assertOk()
            ->assertSee('value="7A" selected', false)
            ->assertSee('value="9A"', false);

        $this->actingAs($siswa, 'siswa')->put('/profil/data', [
            'nama_lengkap' => $siswa->nama_lengkap,
            'email' => $siswa->email,
            'kelas' => '13X',
        ])->assertSessionHasErrors('kelas');

        $this->actingAs($siswa, 'siswa')->put('/profil/data', [
            'nama_lengkap' => $siswa->nama_lengkap,
            'email' => $siswa->email,
            'kelas' => '9a',
        ])->assertRedirect(route('siswa.profil'));

        $this->assertSame('9A', $siswa->fresh()->kelas);
    }

    public function test_api_superadmin_kelola_kelas_dan_siswa_bisa_melihat_daftar(): void
    {
        $admin = Superadmin::factory()->create();

        $this->actingAs($admin, 'superadmin')->postJson('/api/superadmin/kelas', ['nama' => '11c'])
            ->assertCreated()
            ->assertJsonPath('data.nama', '11C');

        $kelasId = Kelas::where('nama', '11C')->firstOrFail()->id;

        $this->actingAs($admin, 'superadmin')->putJson('/api/superadmin/kelas/'.$kelasId, ['nama' => '11D'])
            ->assertOk()
            ->assertJsonPath('data.nama', '11D');

        $this->actingAs($admin, 'superadmin')->deleteJson('/api/superadmin/kelas/'.$kelasId)->assertOk();

        $this->assertDatabaseMissing('kelas', ['id' => $kelasId]);

        $siswa = Siswa::factory()->create();
        $this->actingAs($siswa, 'siswa')->getJson('/api/kelas')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.nama', '7A');
    }
}
