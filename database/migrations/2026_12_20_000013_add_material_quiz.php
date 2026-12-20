<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_materials', fn (Blueprint $table) => $table->mediumText('quiz')->nullable());
        Schema::table('material_progress', fn (Blueprint $table) => $table->json('quiz_result')->nullable());
    }

    public function down(): void
    {
        Schema::table('material_progress', fn (Blueprint $table) => $table->dropColumn('quiz_result'));
        Schema::table('learning_materials', fn (Blueprint $table) => $table->dropColumn('quiz'));
    }
};
