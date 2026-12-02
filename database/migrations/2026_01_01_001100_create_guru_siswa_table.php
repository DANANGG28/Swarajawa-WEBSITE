<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru_siswa', function (Blueprint $table) {
            // Tabel pivot: pasangan (guru, siswa, kelas, mapel) sudah unik, jadi
            // kolom itu sendiri yang menjadi primary key. Tidak ada surrogate id,
            // sehingga `attach()` tidak butuh nilai yang di-generate di PHP.
            $table->foreignUuid('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignUuid('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('kelas');
            $table->string('mata_pelajaran')->default('Bahasa Jawa');
            $table->timestamps();

            $table->primary(['guru_id', 'siswa_id', 'kelas', 'mata_pelajaran'], 'guru_siswa_pkey');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_siswa');
    }
};
