<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->timestamp('revoked_at')->nullable()->after('occurred_at');
            $table->string('revoked_reason', 255)->nullable()->after('revoked_at');
            $table->index(['user_id', 'revoked_at'], 'point_tx_user_revoked_idx');
        });
    }

    public function down(): void
    {
        Schema::table('point_transactions', function (Blueprint $table): void {
            $table->dropIndex('point_tx_user_revoked_idx');
            $table->dropColumn(['revoked_at', 'revoked_reason']);
        });
    }
};
