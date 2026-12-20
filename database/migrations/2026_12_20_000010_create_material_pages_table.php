<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_id')->constrained('material_progress')->cascadeOnDelete();
            $table->uuid('file_id');
            $table->unsignedInteger('page');
            $table->unsignedInteger('pages');
            $table->timestamps();
            $table->unique(['progress_id', 'file_id', 'page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_pages');
    }
};
