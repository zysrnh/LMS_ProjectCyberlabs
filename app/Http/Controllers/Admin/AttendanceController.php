<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\SessionAttendance;
use App\Services\AttendanceWorkbook;
use App\Services\AttendanceRecapWorkbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController
{
    public function __construct(private AdminData $data, private AttendanceWorkbook $workbook, private AttendanceRecapWorkbook $recapWorkbook) {}

    public function recap(Request $request): StreamedResponse
    {
        $today = now('Asia/Jakarta')->toDateString();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['siswa', 'guru'])],
            'mulai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'siswa';
        $from = $filters['mulai'] ?? now('Asia/Jakarta')->startOfMonth()->toDateString();
        $to = $filters['sampai'] ?? $today;
        if ($from > $to) {
            throw ValidationException::withMessages(['mulai' => 'Tanggal mulai harus sebelum atau sama dengan tanggal akhir.']);
        }
        $classes = $this->data->classes()->with('paket')->orderBy('paket_id')->orderBy('id')->get();
        $classId = $tab === 'siswa' && isset($filters['kelas_id']) ? (int) $filters['kelas_id'] : null;
        if ($classId !== null) {
            abort_unless($classes->contains('id', $classId), 404);
        }
        $people = $tab === 'siswa'
            ? $this->data->students()->when($classId, fn ($query) => $query->where('kelas_id', $classId))->with('kelas.paket')->orderBy('name')->get()
            : $this->data->teachers()->orderBy('name')->get();
        $userIds = $people->modelKeys();
        $dailyRecords = Attendance::with(['user', 'kelas.paket'])
            ->whereBetween('attendance_date', [$from, $to])->whereIn('user_id', $userIds)->get();
        $sessionRecords = SessionAttendance::with(['user', 'session.subject', 'session.kelas.paket'])
            ->whereIn('user_id', $userIds)->whereHas('session', function ($query) use ($from, $to, $classId, $tab, $request): void {
                $query->whereBetween('scheduled_on', [$from, $to])->when($classId, fn ($q) => $q->where('kelas_id', $classId))
                    ->when($tab === 'guru', fn ($q) => $q->where('teacher_id', $request->user()->id));
            })->get();
        $classLabel = $classId ? $classes->firstWhere('id', $classId)->paket->nama.' · '.$classes->firstWhere('id', $classId)->nama : 'Semua kelas';

        return $this->recapWorkbook->download($people, $dailyRecords, $sessionRecords, $tab, $from, $to, $classLabel);
    }

    public function template(Request $request): StreamedResponse|RedirectResponse
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['siswa', 'guru'])],
            'tanggal' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'siswa';
        $date = $filters['tanggal'] ?? now('Asia/Jakarta')->toDateString();
        $classId = null;
        if ($tab === 'siswa') {
            $classId = isset($filters['kelas_id'])
                ? $this->data->classes()->findOrFail($filters['kelas_id'])->id
                : $this->data->classes()->orderBy('id')->first()?->id;
            if (! $classId) {
                return to_route('admin.absensi.index')->withErrors(['kelas_id' => 'Buat kelas terlebih dahulu untuk mengunduh template.']);
            }
        }
        $people = $tab === 'siswa'
            ? $this->data->students()->where('kelas_id', $classId)->orderBy('name')->get()
            : $this->data->teachers()->orderBy('name')->get();
        $records = Attendance::whereDate('attendance_date', $date)
            ->whereIn('user_id', $people->modelKeys())->get()->keyBy('user_id');
        return $this->workbook->download($people, $records, $date, $tab, $classId);
    }

    public function import(Request $request): RedirectResponse
    {
        $filters = $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:5120'],
            'tab' => ['required', Rule::in(['siswa', 'guru'])],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'kelas_id' => ['required_if:tab,siswa', 'nullable', 'integer'],
        ]);
        $classId = $filters['tab'] === 'siswa' ? (int) $filters['kelas_id'] : null;
        $records = $this->workbook->read($request->file('file')->getPathname(), $filters['tanggal'], $filters['tab'], $classId);
        $request->merge(['records' => $records]);

        return $this->store($request);
    }

    public function index(Request $request): View
    {
        $today = now('Asia/Jakarta')->toDateString();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['siswa', 'guru'])],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kelas_id' => ['nullable', 'integer'],
            'sesi_id' => ['nullable', 'integer'],
        ]);
        $actor = $request->user();
        $tab = $filters['tab'] ?? ($actor->isGuru() ? 'guru' : 'siswa');
        $date = $filters['tanggal'] ?? $today;
        $classes = $this->data->classes()->with('paket')->orderBy('paket_id')->orderBy('id')->get();
        $classId = $filters['kelas_id'] ?? $classes->first()?->id;
        if ($classId !== null) {
            abort_unless($classes->contains('id', (int) $classId), 404);
        }

        $people = $tab === 'siswa'
            ? $this->data->students()->when($classId, fn ($query) => $query->where('kelas_id', $classId))
                ->when(! $classId, fn ($query) => $query->whereRaw('1 = 0'))->with('registration')->orderBy('name')->get()
            : $this->data->teachers()->when($actor->isGuru(), fn ($query) => $query->whereKey($actor->id))
                ->orderBy('name')->get();
        $records = Attendance::whereDate('attendance_date', $date)
            ->whereIn('user_id', $people->modelKeys())->get()->keyBy('user_id');
        $markedDates = Attendance::whereIn('user_id', $people->modelKeys())
            ->pluck('attendance_date')->map(fn ($recordDate) => substr((string) $recordDate, 0, 10));
        if ($tab === 'siswa' && $classId) {
            $sessionDates = AttendanceSession::where('kelas_id', $classId)
                ->when($actor->isGuru(), fn ($query) => $query->where('teacher_id', $actor->id))
                ->whereHas('records', fn ($query) => $query->whereIn('user_id', $people->modelKeys()))
                ->pluck('scheduled_on')->map(fn ($sessionDate) => substr((string) $sessionDate, 0, 10));
            $markedDates = $markedDates->concat($sessionDates);
        }
        $markedDates = $markedDates->unique()->values()->all();
        $sessions = $tab === 'siswa' && $classId
            ? AttendanceSession::where('kelas_id', $classId)->whereDate('scheduled_on', $date)
                ->when($actor->isGuru(), fn ($query) => $query->where('teacher_id', $actor->id))
                ->with(['subject', 'teacher'])->orderBy('starts_at')->get()
            : collect();
        $hasDailySchedule = $tab !== 'siswa' || $sessions->isNotEmpty();
        $session = isset($filters['sesi_id']) ? $sessions->firstWhere('id', (int) $filters['sesi_id']) : null;
        if (isset($filters['sesi_id'])) {
            abort_unless($session, 404);
            $records = $session->records()->whereIn('user_id', $people->modelKeys())->get()->keyBy('user_id');
        }
        $statusTotals = collect(array_keys(Attendance::STATUSES))
            ->mapWithKeys(fn (string $status): array => [$status => $records->where('status', $status)->count()]);
        $attendancePercentage = $people->isNotEmpty()
            ? (int) round($statusTotals['hadir'] / $people->count() * 100)
            : 0;
        $own = $actor->isGuru() ? Attendance::where('user_id', $actor->id)->whereDate('attendance_date', $today)->first() : null;
        $todayMeetings = $actor->isGuru() ? AttendanceSession::where('teacher_id', $actor->id)
            ->whereDate('scheduled_on', $today)->whereIn('kelas_id', $this->data->classes()->select('id'))
            ->with(['subject', 'kelas.paket'])->withCount('records')->orderBy('starts_at')->get() : collect();

        return view('admin.absensi.index', compact('tab', 'date', 'today', 'classes', 'classId', 'people', 'records', 'statusTotals', 'attendancePercentage', 'hasDailySchedule', 'own', 'sessions', 'session', 'todayMeetings', 'markedDates'));
    }

    public function storeSession(Request $request, AttendanceSession $session): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor->isPengawas(), 403);
        $this->data->classes()->findOrFail($session->kelas_id);
        abort_if($actor->isGuru() && (int) $session->teacher_id !== (int) $actor->id, 403);
        $today = now('Asia/Jakarta')->toDateString();
        abort_if($session->scheduled_on->toDateString() > $today, 422);
        abort_if($actor->isGuru() && $session->scheduled_on->toDateString() < $today, 403);
        $data = $request->validate([
            'records' => ['required', 'array', 'min:1'],
            'records.*' => ['nullable', Rule::in(array_keys(Attendance::STATUSES))],
        ]);
        $records = $data['records'];
        $ids = array_keys($records);
        abort_unless(collect($ids)->every(fn ($id) => ctype_digit((string) $id)), 422);
        $allowed = $this->data->students()->where('kelas_id', $session->kelas_id)->whereIn('users.id', $ids)->count();
        abort_unless($allowed === count($ids), 403);
        DB::transaction(function () use ($session, $records, $actor): void {
            $pointService = app(\App\Services\LearningPointService::class);
            foreach ($records as $userId => $status) {
                if ($status === null) {
                    SessionAttendance::where('attendance_session_id', $session->id)->where('user_id', $userId)->delete();
                    $pointService->syncAttendanceStatus((int) $userId, $session, null);

                    continue;
                }
                SessionAttendance::updateOrCreate(
                    ['attendance_session_id' => $session->id, 'user_id' => $userId],
                    ['status' => $status, 'recorded_by' => $actor->id]
                );
                $pointService->syncAttendanceStatus((int) $userId, $session, $status);
            }
        });

        return to_route('admin.absensi.index', [
            'tab' => 'siswa', 'tanggal' => $session->scheduled_on->toDateString(),
            'kelas_id' => $session->kelas_id, 'sesi_id' => $session->id,
        ])->with('status', 'Absensi sesi berhasil disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor->isPengawas(), 403);
        $today = now('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'tab' => ['required', Rule::in(['siswa', 'guru'])],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'kelas_id' => ['required_if:tab,siswa', 'nullable', 'integer'],
            'records' => ['required', 'array', 'min:1'],
            'records.*' => ['nullable', Rule::in(array_keys(Attendance::STATUSES))],
        ]);
        abort_if($actor->isGuru() && $data['tanggal'] < $today, 403);
        if ($data['tab'] === 'guru') {
            abort_unless($actor->isAdmin(), 403);
            $people = $this->data->teachers();
            $classId = null;
        } else {
            $classId = $this->data->classes()->findOrFail($data['kelas_id'])->id;
            $people = $this->data->students()->where('kelas_id', $classId);
            if (! AttendanceSession::where('kelas_id', $classId)->whereDate('scheduled_on', $data['tanggal'])
                ->when($actor->isGuru(), fn ($query) => $query->where('teacher_id', $actor->id))->exists()) {
                throw ValidationException::withMessages(['tanggal' => 'Absensi Harian hanya dapat dicatat pada tanggal yang memiliki jadwal pertemuan.']);
            }
        }

        $ids = array_keys($data['records']);
        abort_unless(collect($ids)->every(fn ($id) => ctype_digit((string) $id)), 422);
        $allowed = $people->whereIn('users.id', $ids)->get()->keyBy('id');
        abort_unless($allowed->count() === count($ids), 403);

        DB::transaction(function () use ($data, $actor, $classId): void {
            $pointService = app(\App\Services\LearningPointService::class);
            foreach ($data['records'] as $userId => $status) {
                $existing = Attendance::where('user_id', $userId)->whereDate('attendance_date', $data['tanggal'])
                    ->lockForUpdate()->first();
                if ($status === null) {
                    if ($existing) {
                        if ($data['tab'] === 'siswa') {
                            $pointService->syncDailyAttendanceStatus((int) $userId, $existing, null);
                        }
                        $existing->delete();
                    }

                    continue;
                }
                $record = $existing ?? new Attendance(['user_id' => $userId, 'attendance_date' => $data['tanggal']]);
                $record->fill(['kelas_id' => $classId, 'status' => $status, 'recorded_by' => $actor->id]);
                if ($status !== 'hadir') {
                    $record->checked_in_at = null;
                    $record->checked_out_at = null;
                }
                $record->save();
                if ($data['tab'] === 'siswa') {
                    $pointService->syncDailyAttendanceStatus((int) $userId, $record, $status);
                }
            }
        });

        return to_route('admin.absensi.index', [
            'tab' => $data['tab'], 'tanggal' => $data['tanggal'], 'kelas_id' => $classId,
        ])->with('status', 'Absensi berhasil disimpan.');
    }

    public function check(Request $request): RedirectResponse
    {
        $teacher = $request->user();
        abort_unless($teacher->isGuru(), 403);
        $action = $request->validate(['action' => ['required', Rule::in(['in', 'out'])]])['action'];
        $date = now('Asia/Jakarta')->toDateString();

        DB::transaction(function () use ($teacher, $action, $date): void {
            $record = Attendance::where('user_id', $teacher->id)->whereDate('attendance_date', $date)
                ->lockForUpdate()->first();
            if ($action === 'in') {
                if ($record?->checked_in_at) {
                    return;
                }
                $record ??= new Attendance(['user_id' => $teacher->id, 'attendance_date' => $date]);
                $record->fill(['status' => 'hadir', 'recorded_by' => $teacher->id, 'checked_in_at' => now(), 'checked_out_at' => null])->save();
            } else {
                if (! $record?->checked_in_at || $record->status !== 'hadir') {
                    throw ValidationException::withMessages(['action' => 'Catat masuk terlebih dahulu.']);
                }
                if (! $record->checked_out_at) {
                    $record->update(['checked_out_at' => now()]);
                }
            }
        });

        return to_route('admin.absensi.index', ['tab' => 'guru'])->with('status', $action === 'in' ? 'Kehadiran masuk tercatat.' : 'Kehadiran pulang tercatat.');
    }
}
