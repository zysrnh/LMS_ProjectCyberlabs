<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->string('meeting_url', 2048)->nullable()->after('ends_at');
            $table->text('meeting_notes')->nullable()->after('meeting_url');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->dropColumn(['meeting_url', 'meeting_notes']);
        });
    }
};
