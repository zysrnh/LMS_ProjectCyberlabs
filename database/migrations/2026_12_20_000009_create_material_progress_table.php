<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['learning_material_id', 'user_id']);
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('last_opened_at');
            $table->uuid('file_id')->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->unsignedInteger('pages')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_progress');
    }
};
