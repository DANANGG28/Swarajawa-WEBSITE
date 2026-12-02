<?php

use App\Models\Kelas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode', 16)->nullable()->unique();
            // Lebar kolom sengaja longgar: nama kelas lama di data siswa harus
            // tetap bisa dipindahkan apa adanya sebelum superadmin menggantinya.
            $table->string('nama', 20)->unique();
            $table->timestamps();
        });

        // Nama kelas yang sudah dipakai siswa wajib tetap ada di tabel ini;
        // kolom `siswa.kelas` menyimpan nama, bukan id.
        $namaLama = $this->kelasLama();

        $namaAwal = collect(['7A', '7B', '7C', '8A', '8B', '9A']);

        $now = now();

        foreach ($namaLama->concat($namaAwal)->unique()->values() as $nama) {
            // Insert lewat model, bukan DB::table(): id kini UUID dan diisi
            // oleh trait PunyaKode, bukan default database.
            if (Kelas::query()->where('nama', $nama)->exists()) {
                continue;
            }

            Kelas::create(['nama' => $nama]);
        }

        $this->bakukanSiswa();
        $this->bakukanRelasiGuru();
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }

    /**
     * @return Collection<int, string>
     */
    private function kelasLama()
    {
        return DB::table('siswa')->distinct()->pluck('kelas')
            ->map(fn ($nama) => mb_strtoupper(trim((string) $nama)))
            ->filter();
    }

    /**
     * "7a" dan "7A" harus menunjuk kelas yang sama supaya dropdown,
     * perankingan kelas, dan filter tidak memisahkan siswa.
     */
    private function bakukanSiswa(): void
    {
        DB::table('siswa')->whereNotNull('kelas')->update(['kelas' => DB::raw('UPPER(TRIM(kelas))')]);
    }

    /**
     * Relasi guru–siswa punya kunci unik (guru, siswa, kelas, mapel), jadi
     * pembakuan bisa bentrok; duplikat dibuang sebelum pembakuan.
     */
    private function bakukanRelasiGuru(): void
    {
        $rows = DB::table('guru_siswa')->select('guru_id', 'siswa_id', 'kelas', 'mata_pelajaran')->get();

        $terlihat = [];
        $duplikat = [];

        foreach ($rows as $row) {
            $kunci = implode('|', [
                $row->guru_id,
                $row->siswa_id,
                mb_strtoupper(trim((string) $row->kelas)),
                $row->mata_pelajaran,
            ]);

            if (isset($terlihat[$kunci])) {
                $duplikat[] = $row;

                continue;
            }

            $terlihat[$kunci] = true;
        }

        // Pivot tidak punya surrogate id; hapus duplikat lewat kunci aslinya.
        foreach ($duplikat as $row) {
            DB::table('guru_siswa')
                ->where('guru_id', $row->guru_id)
                ->where('siswa_id', $row->siswa_id)
                ->where('kelas', $row->kelas)
                ->where('mata_pelajaran', $row->mata_pelajaran)
                ->delete();
        }

        DB::table('guru_siswa')->whereNotNull('kelas')->update(['kelas' => DB::raw('UPPER(TRIM(kelas))')]);
    }
};
