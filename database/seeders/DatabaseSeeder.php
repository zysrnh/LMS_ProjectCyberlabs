<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $newStaff = ! \App\Models\User::where('role', 'guru')->exists();

        $this->call([
            PasSeeder::class,
            GuruSeeder::class,
            AdminOperasionalSeeder::class,
        ]);
        if ($newStaff) {
            $this->call(GuruPaketSeeder::class);
        }
    }
}
