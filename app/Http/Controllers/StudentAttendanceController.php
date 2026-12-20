<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ExamAccess;
use App\Models\SessionAttendance;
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
        $sessionRecords = SessionAttendance::where('user_id', $student->id)
            ->with(['session.subject', 'session.kelas'])
            ->orderByDesc(AttendanceSession::select('scheduled_on')->whereColumn('attendance_sessions.id', 'session_attendances.attendance_session_id'))
            ->paginate(20, ['*'], 'halaman_sesi');
        $upcoming = AttendanceSession::where('kelas_id', $student->kelas->id)
            ->where('scheduled_on', '>=', now('Asia/Jakarta')->toDateString())
            ->with(['subject', 'teacher'])->orderBy('scheduled_on')->orderBy('starts_at')->limit(10)->get();

        return view('siswa.absensi', [
            'siswa' => $student,
            'records' => $records,
            'sessionRecords' => $sessionRecords,
            'upcoming' => $upcoming,
            'examsOpen' => ExamAccess::isOpen(),
        ]);
    }
}
