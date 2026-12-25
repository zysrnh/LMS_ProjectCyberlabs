<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ExamAccess;
use App\Models\SessionAttendance;
use App\Models\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class StudentAttendanceController
{
    public function index(): View|RedirectResponse
    {
        $entry = session('student_pin_id')
            ? StudentRegistration::with('student.kelas.paket')->where('student_id', session('student_pin_id'))->first()
            : null;
        if (! $entry?->hasPinSession() || ! $entry->student?->isSiswa() || ! $entry->student->kelas) {
            return redirect()->guest(route('student.login'));
        }

        $student = $entry->student->setRelation('registration', $entry)->withStudentClassContext();
        $records = Attendance::where('user_id', $student->id)->orderByDesc('attendance_date')->get();
        $sessionRecords = SessionAttendance::where('user_id', $student->id)
            ->with(['session.subject', 'session.kelas'])
            ->orderByDesc(AttendanceSession::select('scheduled_on')->whereColumn('attendance_sessions.id', 'session_attendances.attendance_session_id'))
            ->paginate(20, ['*'], 'halaman_sesi');
        $allSessionRecords = SessionAttendance::where('user_id', $student->id)
            ->with('session.subject')->get();
        $historyEntries = $records->map(fn (Attendance $record): array => [
            'date' => $record->attendance_date->toDateString(),
            'subject' => 'Harian',
            'time' => $record->checked_in_at?->timezone('Asia/Jakarta')->format('H:i'),
            'status' => $record->status,
        ])->concat($allSessionRecords->filter(fn (SessionAttendance $record): bool => $record->session !== null)
            ->map(fn (SessionAttendance $record): array => [
                'date' => $record->session->scheduled_on->toDateString(),
                'subject' => $record->session->subject?->nama ?? 'Pertemuan',
                'time' => substr($record->session->starts_at, 0, 5),
                'status' => $record->status,
            ]))->sortByDesc(fn (array $entry): string => $entry['date'].' '.$entry['time'])->values();
        $statusTotals = collect(array_keys(Attendance::STATUSES))
            ->mapWithKeys(fn (string $status): array => [$status => $historyEntries->where('status', $status)->count()]);
        $historyPage = LengthAwarePaginator::resolveCurrentPage('halaman_riwayat');
        $history = new LengthAwarePaginator($historyEntries->forPage($historyPage, 12)->values(), $historyEntries->count(), 12, $historyPage, [
            'path' => request()->url(), 'pageName' => 'halaman_riwayat',
        ]);
        $history->appends(request()->query());
        $upcoming = AttendanceSession::where('kelas_id', $student->kelas->id)
            ->where('scheduled_on', '>=', now('Asia/Jakarta')->toDateString())
            ->with(['subject', 'teacher'])->orderBy('scheduled_on')->orderBy('starts_at')->limit(10)->get();

        return view('siswa.absensi', [
            'siswa' => $student,
            'history' => $history,
            'statusTotals' => $statusTotals,
            'sessionRecords' => $sessionRecords,
            'upcoming' => $upcoming,
            'examsOpen' => ExamAccess::isOpen(),
        ]);
    }
}
