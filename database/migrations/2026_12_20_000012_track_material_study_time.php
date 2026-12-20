<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_progress', function (Blueprint $table) {
            $table->unsignedInteger('active_seconds')->nullable();
            $table->timestamp('last_counted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('material_progress', function (Blueprint $table) {
            $table->dropColumn(['active_seconds', 'last_counted_at']);
        });
    }
};
