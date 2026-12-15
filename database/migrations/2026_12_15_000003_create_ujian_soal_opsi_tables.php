<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['paket_id', 'kelas_id', 'mata_pelajaran_id']);
        });

        Schema::create('soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->string('tipe'); // pg | essay
            $table->text('pertanyaan');
            $table->decimal('bobot', 8, 2)->default(1);
            $table->unsignedInteger('urutan')->default(1);
            $table->string('kunci')->nullable();
            $table->text('pembahasan')->nullable();
            $table->timestamps();
        });

        Schema::create('opsi_soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->string('label', 5);
            $table->text('teks');
            $table->boolean('is_benar')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opsi_soal');
        Schema::dropIfExists('soal');
        Schema::dropIfExists('ujian');
    }
};
