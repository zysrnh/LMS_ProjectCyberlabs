<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AllPackagesStudentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Seeder akun uji hanya tersedia di lingkungan local atau testing.');
        }

        DB::transaction(function (): void {
            $class = Kelas::whereHas('paket', fn ($query) => $query->where('is_active', true))
                ->orderBy('paket_id')->orderBy('id')->firstOrFail();
            $student = User::where('email', 'siswa.semua@lms.test')->lockForUpdate()->first();
            if ($student && (! $student->isSiswa() || ! $student->all_packages_access)) {
                throw new RuntimeException('Email akun uji sudah digunakan akun lain.');
            }
            if (! $student) {
                $student = User::create([
                    'name' => 'Siswa Uji Semua Paket',
                    'email' => 'siswa.semua@lms.test',
                    'password' => Str::random(48),
                    'role' => 'siswa',
                    'kelas_id' => $class->id,
                ]);
                $student->forceFill(['all_packages_access' => true])->save();
            }
            if (! $student->registration()->exists()) {
                $registration = StudentRegistration::create([
                    'name' => $student->name,
                    'email' => $student->email,
                    'kelas_id' => $student->kelas_id,
                    'email_verified_at' => now(),
                    'profile' => [],
                ]);
                $registration->forceFill(['student_id' => $student->id, 'pin_hash' => Hash::make('123456')])->save();
            }
        });
    }
}
