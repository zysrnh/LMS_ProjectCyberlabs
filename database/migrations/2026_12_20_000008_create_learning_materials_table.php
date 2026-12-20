<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('chapter');
            $table->string('subchapter')->nullable();
            $table->string('title');
            $table->longText('body')->nullable();
            $table->string('youtube_id', 11)->nullable();
            $table->json('files');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['kelas_id', 'mata_pelajaran_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
    }
};
