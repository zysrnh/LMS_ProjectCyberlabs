<?php

use App\Models\StudentRegistration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'siswa')->whereNotNull('kelas_id')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('student_registrations')
                    ->whereColumn('student_registrations.student_id', 'users.id');
            })->chunkById(200, function ($students): void {
                foreach ($students as $student) {
                    $email = $student->email;
                    if ($email && StudentRegistration::where('email', $email)->exists()) {
                        $email = null;
                    }
                    $registration = StudentRegistration::create([
                        'name' => $student->name,
                        'email' => $email,
                        'kelas_id' => $student->kelas_id,
                        'profile' => [],
                    ]);
                    $registration->student_id = $student->id;
                    $registration->save();
                }
            });
    }

    public function down(): void
    {
        // Keep registrations that may have since been activated.
    }
};
