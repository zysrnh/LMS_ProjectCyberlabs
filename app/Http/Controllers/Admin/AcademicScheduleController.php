<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicEvent;
use App\Models\AcademicSchedule;
use App\Models\AttendanceSession;
use App\Models\MataPelajaran;
use App\Notifications\StudentNotice;
use App\Services\StudentNotifier;
use App\Services\AcademicCalendar;
use App\Services\AcademicScheduleService;
use App\Services\AcademicScheduleWorkbook;
use App\Services\AttendanceSessionWorkbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicScheduleController extends Controller
{
    public function __construct(
        private AdminData $data,
        private AcademicScheduleService $schedules,
        private AcademicScheduleWorkbook $workbook,
        private AcademicCalendar $calendar,
    ) {}

    public function index(Request $request): View
    {
        $classes = $this->data->classes()->with('paket')->orderBy('paket_id')->orderBy('nama')->get();
        $subjects = MataPelajaran::orderBy('nama')->get();
        $teachers = $this->data->teachers()->orderBy('name')->get();
        $calendar = $this->calendar->month($request);
        $calendarFilters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sesi_kelas' => ['nullable', 'integer'],
        ]);
        $selectedDate = $calendarFilters['tanggal'] ?? ($calendar['month']->isCurrentMonth()
            ? now('Asia/Jakarta')->toDateString() : $calendar['month']->toDateString());
        $firstDate = $calendar['days'][0]['date'];
        $lastDate = last($calendar['days'])['date'];
        if ($selectedDate < $firstDate || $selectedDate > $lastDate) {
            $selectedDate = $calendar['month']->toDateString();
        }
        $sessionClassId = $calendarFilters['sesi_kelas'] ?? null;
        $calendarSessions = AttendanceSession::whereIn('kelas_id', $this->data->classes()->select('id'))
            ->when($sessionClassId, fn ($query) => $query->where('kelas_id', $sessionClassId))
            ->whereBetween('scheduled_on', [$firstDate, $lastDate])
            ->with(['kelas.paket', 'subject', 'teacher'])->orderBy('starts_at')->get()->groupBy(fn ($session) => $session->scheduled_on->toDateString());
        return view('admin.jadwal.index', compact('classes', 'subjects', 'teachers', 'calendar', 'selectedDate', 'sessionClassId', 'calendarSessions'));
    }

    public function saveSession(Request $request, ?AttendanceSession $session = null): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_on' => ['required', 'date_format:Y-m-d'],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajaran', 'id')],
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'meeting_url' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'meeting_notes' => ['nullable', 'string', 'max:500'],
        ]);
        $this->persistSessions([$data], $session);

        return to_route('admin.jadwal.index', ['bulan' => substr($data['scheduled_on'], 0, 7), 'tanggal' => $data['scheduled_on']])
            ->with('status', 'Jadwal pertemuan berhasil disimpan.');
    }

    public function storeSessions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_on' => ['required', 'date_format:Y-m-d'],
            'meetings' => ['required', 'array', 'min:1', 'max:50'],
            'meetings.*' => ['required', 'array'],
            'meetings.*.kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'meetings.*.mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajaran', 'id')],
            'meetings.*.teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')],
            'meetings.*.starts_at' => ['required', 'date_format:H:i'],
            'meetings.*.ends_at' => ['required', 'date_format:H:i', 'after:meetings.*.starts_at'],
            'meetings.*.meeting_url' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'meetings.*.meeting_notes' => ['nullable', 'string', 'max:500'],
        ]);
        $meetings = array_map(fn (array $meeting): array => ['scheduled_on' => $data['scheduled_on']] + $meeting, $data['meetings']);
        foreach ($meetings as $meeting) {
            if ($meeting['ends_at'] <= $meeting['starts_at']) {
                throw ValidationException::withMessages(['meetings' => 'Jam selesai harus setelah jam mulai.']);
            }
        }
        $this->persistSessions($meetings);

        return to_route('admin.jadwal.index', ['bulan' => substr($data['scheduled_on'], 0, 7), 'tanggal' => $data['scheduled_on']])
            ->with('status', count($meetings).' pertemuan berhasil disimpan.');
    }

    private function persistSessions(array $meetings, ?AttendanceSession $session = null): void
    {
        $createdSessions = DB::transaction(function () use ($meetings, $session): array {
            $created = [];
            \App\Models\Kelas::orderBy('id')->lockForUpdate()->get(['id']);
            foreach ($meetings as $index => $data) {
                if ($session && $session->records()->exists() && (
                    $session->kelas_id != $data['kelas_id'] || $session->scheduled_on->toDateString() !== $data['scheduled_on']
                    || $session->mata_pelajaran_id != $data['mata_pelajaran_id']
                )) {
                    throw ValidationException::withMessages(['scheduled_on' => 'Kelas, tanggal, dan mapel sesi yang sudah memiliki absensi tidak dapat diubah.']);
                }
                $conflict = AttendanceSession::where('scheduled_on', $data['scheduled_on'])
                    ->when($session, fn ($query) => $query->whereKeyNot($session->id))
                    ->where('kelas_id', $data['kelas_id'])
                    ->whereRaw('substr(starts_at, 1, 5) < ?', [$data['ends_at']])
                    ->whereRaw('substr(ends_at, 1, 5) > ?', [$data['starts_at']])->exists();
                if ($conflict) {
                    $prefix = count($meetings) > 1 ? 'Mapel '.($index + 1).': ' : '';
                    throw ValidationException::withMessages(['scheduled_on' => $prefix.'Kelas ini sudah memiliki sesi pada jam tersebut.']);
                }
                if ($session) {
                    $session->update($data);
                } else {
                    $created[] = AttendanceSession::create($data);
                }
            }
            return $created;
        });
        foreach ($createdSessions as $created) {
            $subject = $created->subject?->nama ?? 'Pelajaran';
            app(StudentNotifier::class)->sendToClass($created->kelas_id, new StudentNotice(
                'Jadwal pertemuan baru',
                $subject.' · '.$created->scheduled_on->locale('id')->translatedFormat('d M Y').' · '.substr($created->starts_at, 0, 5).' WIB',
                route('student.attendance', [], false),
                'schedule',
            ));
        }
    }

    public function updateMeetingLink(Request $request, AttendanceSession $session): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor->isPengawas(), 403);
        $this->data->classes()->findOrFail($session->kelas_id);
        abort_if($actor->isGuru() && (int) $session->teacher_id !== (int) $actor->id, 403);

        $data = $request->validate([
            'meeting_url' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'meeting_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'meeting_url.*' => 'Masukkan link Zoom/Meet yang valid (diawali https:// atau http://).',
        ]);

        $session->update([
            'meeting_url' => filled($data['meeting_url'] ?? null) ? trim($data['meeting_url']) : null,
            'meeting_notes' => filled($data['meeting_notes'] ?? null) ? trim($data['meeting_notes']) : null,
        ]);

        $date = $session->scheduled_on->toDateString();

        return to_route('admin.jadwal.index', ['bulan' => substr($date, 0, 7), 'tanggal' => $date])
            ->with('status', 'Link pertemuan berhasil disimpan.');
    }

    public function destroySession(AttendanceSession $session): RedirectResponse
    {
        $date = $session->scheduled_on->toDateString();
        if ($session->records()->exists()) {
            return to_route('admin.jadwal.index', ['bulan' => substr($date, 0, 7), 'tanggal' => $date])
                ->withErrors(['sesi' => 'Pertemuan yang sudah memiliki absensi tidak dapat dihapus.']);
        }
        $session->delete();

        return to_route('admin.jadwal.index', ['bulan' => substr($date, 0, 7), 'tanggal' => $date])
            ->with('status', 'Jadwal pertemuan berhasil dihapus.');
    }

    public function sessionTemplate(AttendanceSessionWorkbook $workbook): StreamedResponse
    {
        return $workbook->download($this->data->classes()->with('paket')->get(),
            MataPelajaran::orderBy('nama')->get(), $this->data->teachers()->orderBy('name')->get());
    }

    public function importSessions(Request $request, AttendanceSessionWorkbook $workbook): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:5120']]);
        $count = $workbook->import($request->file('file')->getPathname());

        return to_route('admin.jadwal.index')->with('status', $count.' jadwal sesi berhasil diimpor.');
    }

    public function save(Request $request, ?AcademicSchedule $jadwal = null): RedirectResponse
    {
        $row = $this->schedules->validateRow($request->only([
            'kelas_id', 'mata_pelajaran_id', 'teacher_id', 'day', 'starts_at', 'ends_at',
        ]), 'Jadwal');
        $this->schedules->save([$row], $jadwal);

        return to_route('admin.jadwal.index')->with('status', 'Jadwal berhasil disimpan.');
    }

    public function destroy(AcademicSchedule $jadwal): RedirectResponse
    {
        $jadwal->delete();

        return to_route('admin.jadwal.index')->with('status', 'Jadwal berhasil dihapus.');
    }

    public function template(): StreamedResponse
    {
        return $this->workbook->download([], $this->data->classes()->with('paket')->get(),
            MataPelajaran::orderBy('nama')->get(), $this->data->teachers()->orderBy('name')->get(), true);
    }

    public function export(Request $request): StreamedResponse
    {
        $entries = $this->scheduleQuery($request)->orderBy('kelas_id')->orderBy('day')->orderBy('starts_at')->get();

        return $this->workbook->download($entries, $this->data->classes()->with('paket')->get(),
            MataPelajaran::orderBy('nama')->get(), $this->data->teachers()->orderBy('name')->get(), false);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:5120']]);
        $rows = $this->workbook->read($request->file('file')->getPathname(), $this->schedules);
        $this->schedules->save($rows, replace: true);

        return to_route('admin.jadwal.index')->with('status', count($rows).' baris jadwal berhasil diimpor.');
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        AcademicEvent::create($data);

        return to_route('admin.jadwal.index', ['bulan' => substr($data['starts_on'], 0, 7)])
            ->with('status', 'Agenda akademik berhasil ditambahkan.');
    }

    public function destroyEvent(AcademicEvent $agenda): RedirectResponse
    {
        $agenda->delete();

        return back()->with('status', 'Agenda akademik berhasil dihapus.');
    }

    private function scheduleQuery(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return AcademicSchedule::query()->whereIn('kelas_id', $this->data->classes()->select('id'));
    }
}
