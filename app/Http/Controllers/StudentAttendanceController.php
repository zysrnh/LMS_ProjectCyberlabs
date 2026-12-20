<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ExamAccess;
use App\Models\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentAttendanceController
{
    public function index(): View|RedirectResponse
    {
        $entry = session('student_pin_id')
            ? StudentRegistration::with('student.kelas.paket')->where('student_id', session('student_pin_id'))->first()
            : null;
        if (! $entry?->hasPinSession() || ! $entry->student?->isSiswa() || ! $entry->student->kelas) {
            return to_route('student.login');
        }

        $student = $entry->student->setRelation('registration', $entry)->withStudentClassContext();
        $records = Attendance::where('user_id', $student->id)->orderByDesc('attendance_date')->paginate(20);

        return view('siswa.absensi', [
            'siswa' => $student,
            'records' => $records,
            'examsOpen' => ExamAccess::isOpen(),
        ]);
    }
}
