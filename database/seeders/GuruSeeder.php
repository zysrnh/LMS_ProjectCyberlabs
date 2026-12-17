<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        $gurus = [
            ['name' => 'Guru 1', 'email' => 'guru1@lms.test'],
            ['name' => 'Guru 2', 'email' => 'guru2@lms.test'],
            ['name' => 'Guru 3', 'email' => 'guru3@lms.test'],
        ];

        foreach ($gurus as $guru) {
            User::updateOrCreate(
                ['email' => $guru['email']],
                [
                    'name' => $guru['name'],
                    'password' => Hash::make('password'),
                    'role' => 'guru',
                ]
            );
        }
    }
}
