<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminOperasionalSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $password = Str::password(18, symbols: false);
        $admin = DB::transaction(function () use ($password): User {
            $old = User::where('email', 'guru@lms.test')->where('role', 'guru')
                ->where('name', 'Guru Penilai')->first();
            if ($old) {
                $old->paketAjar()->detach();
                $old->role = 'nonaktif';
                $old->remember_token = null;
                $old->save();
                DB::table('sessions')->where('user_id', $old->id)->delete();
            }

            return User::firstOrCreate(['email' => 'admin@lms.test'], [
                'name' => 'Admin Operasional',
                'role' => 'admin',
                'password' => $password,
            ]);
        });

        if ($admin->wasRecentlyCreated && app()->environment('local')) {
            $this->command?->info("Akun lokal {$admin->email} · Kata sandi awal {$password}");
        }
    }
}
