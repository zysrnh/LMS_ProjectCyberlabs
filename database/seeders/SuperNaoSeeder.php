<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperNaoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'supernao@lms.test'],
            [
                'name' => 'Super Nao',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );
    }
}
