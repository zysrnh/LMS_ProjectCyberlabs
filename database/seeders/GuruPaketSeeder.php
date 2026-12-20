<?php

namespace Database\Seeders;

use App\Models\Paket;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuruPaketSeeder extends Seeder
{
    public function run(): void
    {
        $assignments = [
            'guru1@lms.test' => ['Paket A'],
            'guru2@lms.test' => ['Paket B'],
            'guru3@lms.test' => ['Paket C'],
        ];

        foreach ($assignments as $email => $names) {
            $teacher = User::where('role', 'guru')->where('email', $email)->first();
            if ($teacher && ! $teacher->paketAjar()->exists()) {
                $teacher->paketAjar()->sync(Paket::whereIn('nama', $names)->pluck('id'));
            }
        }
    }
}
