<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->integer('superadmin_slot')->nullable()
                ->virtualAs("CASE WHEN role = 'superadmin' THEN 1 ELSE NULL END")->unique();
        });

        Schema::create('guru_paket', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->primary(['user_id', 'paket_id']);
        });

        if (DB::table('users')->whereIn('role', ['admin', 'superadmin'])->count() === 1) {
            DB::table('users')->where('role', 'admin')->update(['role' => 'superadmin']);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
        Schema::dropIfExists('guru_paket');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['superadmin_slot']);
            $table->dropColumn('superadmin_slot');
        });
    }
};
