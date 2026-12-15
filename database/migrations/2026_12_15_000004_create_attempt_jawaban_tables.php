<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status')->default('berlangsung'); // berlangsung | menunggu_penilaian | selesai
            $table->decimal('nilai_pg', 8, 2)->nullable();
            $table->decimal('nilai_essay', 8, 2)->nullable();
            $table->decimal('nilai_akhir', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'ujian_id']);
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempt')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->foreignId('opsi_id')->nullable()->constrained('opsi_soal')->nullOnDelete();
            $table->longText('teks')->nullable();
            $table->boolean('is_ragu')->default(false);
            $table->decimal('skor', 8, 2)->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['attempt_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban');
        Schema::dropIfExists('attempt');
    }
};
