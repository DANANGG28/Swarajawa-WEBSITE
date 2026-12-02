<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sertifikat_siswa', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode', 16)->nullable()->unique();
            $table->foreignUuid('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignUuid('topik_id')->constrained('topik')->cascadeOnDelete();
            $table->string('nomor_sertifikat', 64)->unique();
            $table->uuid('kode_verifikasi')->unique();
            $table->string('nama_siswa_snapshot');
            $table->string('nis_snapshot', 32)->nullable();
            $table->string('kelas_snapshot', 50)->nullable();
            $table->string('nama_topik_snapshot');
            $table->unsignedInteger('urutan_topik_snapshot');
            $table->unsignedInteger('total_unit_snapshot');
            $table->unsignedInteger('total_soal_snapshot');
            $table->unsignedTinyInteger('rata_skor_snapshot');
            $table->timestamp('diterbitkan_pada');
            $table->timestamps();

            $table->unique(['siswa_id', 'topik_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat_siswa');
    }
};
