<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAccess;
use App\Models\LearningMaterial;
use App\Models\Paket;
use App\Models\Soal;
use App\Models\StudentRegistration;
use App\Services\AcademicCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private AdminData $data) {}

    public function updateExamAccess(Request $request): RedirectResponse
    {
        $request->validate(['open' => ['required', 'boolean']]);
        $open = $request->boolean('open');
        ExamAccess::setOpen($open);

        return to_route('admin.dashboard')->with('status', $open
            ? 'Akses ujian semua paket dibuka.'
            : 'Akses ujian semua paket ditutup.');
    }

    public function index(Request $request, AcademicCalendar $academicCalendar): View
    {
        $search = trim($request->string('cari')->toString());
        $activity = $this->data->attempts()->with(['user', 'ujian.kelas', 'ujian.mataPelajaran'])
            ->whereNotNull('submitted_at')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($match) use ($search): void {
                    $match->whereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('ujian.mataPelajaran', fn ($subject) => $subject->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('ujian.kelas', fn ($class) => $class->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($request->boolean('menunggu'), fn ($query) => $query->where('status', 'menunggu_penilaian'))
            ->latest('submitted_at')->latest('id')->paginate(6)->withQueryString();

        if ($request->header('X-Dashboard-Activity') === '1') {
            return view('admin.activity', compact('activity', 'search'));
        }

        $zone = 'Asia/Jakarta';
        $latest = $this->data->attempts()->max('submitted_at');
        $date = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d'])['tanggal'] ?? null;
        $day = $date
            ? CarbonImmutable::parse($date, $zone)
            : CarbonImmutable::parse($latest)->setTimezone($zone)->startOfDay();

        $hours = array_fill(0, 24, 0);
        $submissions = $this->data->attempts()->where('submitted_at', '>=', $day->utc())
            ->where('submitted_at', '<', $day->addDay()->utc())
            ->select('submitted_at')->cursor();
        foreach ($submissions as $submission) {
            $hours[$submission->submitted_at->setTimezone($zone)->hour]++;
        }

        $distribution = $this->data->students()->leftJoin('kelas', 'kelas.id', '=', 'users.kelas_id')
            ->selectRaw('kelas.paket_id, COUNT(*) as total')->groupBy('kelas.paket_id')
            ->pluck('total', 'paket_id');
        $packages = $this->data->packages()->orderBy('id')->get(['id', 'nama']);
        $groups = $packages->map(fn (Paket $package): array => [
            'id' => $package->id, 'name' => $package->nama, 'count' => $distribution->get($package->id, 0),
        ]);
        if ($distribution->get('')) {
            $groups->push(['id' => null, 'name' => 'Tanpa paket', 'count' => $distribution->get('')]);
        }

        $statuses = $this->data->attempts()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $stats = [
            'paket' => $packages->count(),
            'kelas' => $this->data->classes()->count(),
            'ujian' => $this->data->exams()->count(),
            'soal' => Soal::whereIn('ujian_id', $this->data->exams()->select('id'))->count(),
            'siswa' => $distribution->sum(),
            'guru' => $this->data->teachers()->count(),
            'menunggu' => $statuses->get('menunggu_penilaian', 0),
            'selesai' => $statuses->get('selesai', 0),
            'pendaftaran' => $request->user()->isAdmin()
                ? StudentRegistration::whereNull('student_id')->count()
                : null,
        ];

        $materials = LearningMaterial::whereIn('kelas_id', $this->data->classes()->select('id'))
            ->whereNotNull('published_at')->with(['kelas.paket', 'subject'])->latest('published_at')->latest('id')
            ->get(['id', 'kelas_id', 'mata_pelajaran_id', 'title']);
        $selected = $materials->firstWhere('id', $request->integer('materi')) ?? $materials->first();
        $report = $selected ? $this->data->materialReport($selected->refresh()) : null;

        $calendar = $academicCalendar->month($request);

        return view('admin.dashboard', compact('materials', 'report', 'stats', 'groups', 'hours', 'day', 'activity', 'search', 'calendar'));
    }
}
