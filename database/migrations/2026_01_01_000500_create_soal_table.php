<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode', 16)->nullable()->unique();
            $table->foreignUuid('level_materi_id')->constrained('level_materi')->cascadeOnDelete();
            $table->integer('urutan')->default(0);
            $table->string('tipe_soal');
            $table->text('pertanyaan');
            $table->jsonb('opsi_jawaban')->nullable();
            $table->jsonb('kunci_jawaban')->nullable();
            $table->string('media_audio_url')->nullable();
            $table->integer('bobot_exp')->default(10);
            $table->foreignUuid('guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->foreignUuid('superadmin_id')->nullable()->constrained('superadmin')->nullOnDelete();
            $table->timestamps();

            $table->index('tipe_soal');
            $table->index(['level_materi_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal');
    }
};
