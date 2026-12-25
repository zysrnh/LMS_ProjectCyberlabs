<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('activity_type', 50);
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->integer('points');
            $table->string('reason', 255);
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->unique(['user_id', 'activity_type', 'source_type', 'source_id'], 'point_tx_unique_source');
            $table->index(['user_id', 'occurred_at']);
            $table->index(['activity_type', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_transactions');
    }
};
