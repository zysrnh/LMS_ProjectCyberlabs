<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaController extends Controller
{
    public function __construct(private AdminData $data) {}

    public function photo(int $id): StreamedResponse
    {
        $student = $this->data->students()->findOrFail($id);
        $path = $student->registration?->profile['photo_path'] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'student-photos/') && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $student = $this->data->students()->with(['kelas.paket', 'registration'])->findOrFail($id);
        $attempts = $student->attempts()
            ->whereIn('ujian_id', $this->data->exams()->select('id'))
            ->with('ujian.mataPelajaran')->latest('started_at')->paginate(3, ['*'], 'ujian');
        $student->setAttribute('attempts_count', $attempts->total());
        $materials = LearningMaterial::when(! $student->all_packages_access, fn ($query) => $query->where('kelas_id', $student->kelas_id))
            ->whereHas('progress', fn ($query) => $query->where('user_id', $student->id))
            ->with(['subject', 'progress' => fn ($query) => $query->where('user_id', $student->id)])
            ->orderBy('title')->paginate(3, ['*'], 'materi');
        $returnFilters = array_filter($request->only(['bagian', 'paket_id', 'kelas_id', 'q', 'page']),
            fn ($value) => is_scalar($value) && $value !== '');

        return view('admin.siswa.show', compact('student', 'attempts', 'materials', 'returnFilters'));
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->deleteStudents([$id]);

        return to_route('admin.siswa.index', ['bagian' => 'siswa'])->with('status', 'Siswa dan riwayat terkait berhasil dihapus.');
    }

    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'students' => ['required', 'array', 'min:1', 'max:100'],
            'students.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        $this->deleteStudents($data['students']);

        return to_route('admin.siswa.index', ['bagian' => 'siswa'])
            ->with('status', count($data['students']).' siswa dan riwayat terkait berhasil dihapus.');
    }

    private function deleteStudents(array $ids): void
    {
        $photos = DB::transaction(function () use ($ids) {
            $students = $this->data->students()->lockForUpdate()->whereIn('id', $ids)->get();
            abort_unless($students->count() === count($ids), 404);
            $photos = [];
            foreach ($students as $student) {
                $photo = $student->registration?->profile['photo_path'] ?? null;
                if ($photo && str_starts_with($photo, 'student-photos/')) {
                    $photos[] = $photo;
                }
                $student->delete();
            }

            return $photos;
        });
        if ($photos) {
            Storage::disk('local')->delete($photos);
        }
    }

    public function index(Request $request): View
    {
        $section = $request->query('bagian', 'siswa');
        $section = in_array($section, ['siswa', 'paket', 'persetujuan'], true) ? $section : 'siswa';
        if ($section === 'persetujuan' && ! $request->user()->isAdmin()) {
            abort(403);
        }
        $approvalCount = $request->user()->isAdmin()
            ? StudentRegistration::whereNull('student_id')->count()
                + StudentRegistration::whereNotNull('student_id')->whereNull('pin_hash')->whereNull('activation_dismissed_at')->count()
            : 0;
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $paketList = $this->data->packages()->withCount('kelas')->orderBy('nama')->get();
        $selectedPaket = $paketId ? $paketList->firstWhere('id', $paketId) : null;
        if ($paketId && ! $selectedPaket) {
            $paketId = null;
        }

        $kelasInPaket = $paketId
            ? $this->data->classes()->where('paket_id', $paketId)->orderBy('id')->get()
            : collect();

        $selectedKelas = $kelasId ? $kelasInPaket->firstWhere('id', $kelasId) : null;
        if (! $selectedPaket && $kelasId) {
            $selectedKelas = $this->data->classes()->with('paket')->find($kelasId);
            if ($selectedKelas) {
                $selectedPaket = $selectedKelas->paket;
                $paketId = $selectedPaket?->id;
                $kelasInPaket = $paketId ? $this->data->classes()->where('paket_id', $paketId)->orderBy('id')->get() : collect();
            } else {
                $kelasId = null;
            }
        } elseif ($kelasId && ! $selectedKelas) {
            $kelasId = null;
        }

        $stage = 'paket';
        if ($search !== '' || ($paketId && $kelasId)) {
            $stage = 'siswa';
        } elseif ($paketId) {
            $stage = 'kelas';
        }

        $paketSiswaCounts = collect();
        $kelasSiswaCounts = collect();

        if ($stage === 'paket') {
            $paketSiswaCounts = $this->data->students()
                ->join('kelas', 'users.kelas_id', '=', 'kelas.id')
                ->selectRaw('kelas.paket_id, COUNT(*) as total')
                ->groupBy('kelas.paket_id')
                ->pluck('total', 'paket_id');
        } elseif ($stage === 'kelas') {
            $kelasSiswaCounts = $this->data->students()
                ->whereIn('kelas_id', $kelasInPaket->pluck('id'))
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');
        }

        $siswaList = $this->data->students()
            ->with(['kelas.paket', 'registration'])
            ->withCount(['attempts' => fn ($query) => $query->whereIn('ujian_id', $this->data->exams()->select('id'))])
            ->when($paketId && ! $kelasId, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')->orderBy('id')
            ->paginate($stage === 'siswa' ? 8 : 5)
            ->withQueryString();

        return view('admin.siswa.index', [
            'section' => $section,
            'approvalCount' => $approvalCount,
            'showDismissedActivations' => $request->boolean('aktivasi_dihapus'),
            'awaitingActivation' => $section === 'persetujuan'
                ? StudentRegistration::with('kelas.paket')->whereNotNull('student_id')->whereNull('pin_hash')
                    ->when($request->boolean('aktivasi_dihapus'), fn ($query) => $query->whereNotNull('activation_dismissed_at'),
                        fn ($query) => $query->whereNull('activation_dismissed_at'))
                    ->orderByRaw('CASE WHEN activation_requested_at IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('activation_requested_at')->latest('id')->paginate(5, ['*'], 'aktivasi')->withQueryString()
                : null,
            'dismissedActivationCount' => $section === 'persetujuan'
                ? StudentRegistration::whereNotNull('student_id')->whereNull('pin_hash')->whereNotNull('activation_dismissed_at')->count()
                : 0,
            'pending' => $section === 'persetujuan'
                ? StudentRegistration::with('kelas.paket')->whereNull('student_id')->oldest()->paginate(5, ['*'], 'pendaftaran')->withQueryString()
                : null,
            'stage' => $stage,
            'siswaList' => $siswaList,
            'paketList' => $paketList,
            'kelasInPaket' => $kelasInPaket,
            'paketSiswaCounts' => $paketSiswaCounts,
            'kelasSiswaCounts' => $kelasSiswaCounts,
            'selectedPaket' => $selectedPaket,
            'selectedKelas' => $selectedKelas,
            'kelasList' => $this->data->classes()->with('paket')->orderBy('id')->get(),
            'filters' => [
                'paket_id' => $paketId,
                'kelas_id' => $kelasId,
                'q' => $search,
            ],
        ]);
    }

    public function dismissActivation(StudentRegistration $registration): RedirectResponse
    {
        $updated = StudentRegistration::whereKey($registration->id)->whereNotNull('student_id')
            ->whereNull('pin_hash')->whereNull('activation_dismissed_at')->update(['activation_dismissed_at' => now()]);
        abort_unless($updated, 409);

        return to_route('admin.siswa.index', ['bagian' => 'persetujuan'])->with('status', 'Entri dihapus dari daftar aktivasi. Data siswa tetap tersimpan.');
    }

    public function dismissAllActivations(): RedirectResponse
    {
        StudentRegistration::whereNotNull('student_id')->whereNull('pin_hash')
            ->whereNull('activation_dismissed_at')->update(['activation_dismissed_at' => now()]);

        return to_route('admin.siswa.index', ['bagian' => 'persetujuan'])->with('status', 'Daftar aktivasi dikosongkan. Data siswa tetap tersimpan.');
    }

    public function restoreActivation(StudentRegistration $registration): RedirectResponse
    {
        $updated = StudentRegistration::whereKey($registration->id)->whereNotNull('student_id')
            ->whereNull('pin_hash')->whereNotNull('activation_dismissed_at')->update(['activation_dismissed_at' => null]);
        abort_unless($updated, 409);

        return to_route('admin.siswa.index', ['bagian' => 'persetujuan', 'aktivasi_dihapus' => 1])->with('status', 'Entri dikembalikan ke daftar aktivasi.');
    }

    public function destroyPendingRegistration(StudentRegistration $registration): RedirectResponse
    {
        $deleted = StudentRegistration::whereKey($registration->id)->whereNull('student_id')->delete();
        abort_unless($deleted, 409);

        return to_route('admin.siswa.index', ['bagian' => 'persetujuan'])->with('status', 'Pendaftaran yang belum disetujui berhasil dihapus.');
    }

    public function resendActivation(StudentRegistration $registration): RedirectResponse
    {
        abort_unless($registration->student_id && ! $registration->pin_hash && $registration->notificationEmail(), 409);
        $key = 'student:send:'.$registration->id;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->with('registrationError', 'Tunggu satu menit sebelum mengirim ulang.');
        }
        RateLimiter::hit($key, 60);

        return $this->notifyApproved($registration);
    }

    private function notifyApproved(StudentRegistration $entry): RedirectResponse
    {
        $response = to_route('admin.siswa.index', ['bagian' => 'persetujuan']);
        if ($entry->sendStatus()) {
            if ($entry->activation_requested_at) {
                StudentRegistration::whereKey($entry->id)->where('activation_requested_at', $entry->activation_requested_at)
                    ->update(['activation_requested_at' => null]);
            }

            return $response->with('status', 'Kode aktivasi sudah dikirim ke email siswa atau wali.');
        }

        return $response->with('registrationError', $entry->sendingLimitReached
            ? 'Pendaftaran sudah disetujui. Kode gagal dikirim karena batas kirim email tercapai. Kirim ulang setelah kuota tersedia.'
            : 'Pendaftaran sudah disetujui. Kode gagal dikirim. Periksa email siswa dan layanan pengirim, lalu kirim ulang.');
    }

    public function addEmail(Request $request, StudentRegistration $registration): RedirectResponse
    {
        $data = $request->validateWithBag('approval', ['notification_email' => ['required', 'email', 'max:255']]);
        $registration = DB::transaction(function () use ($registration, $data) {
            $registration = StudentRegistration::lockForUpdate()->findOrFail($registration->id);
            abort_if(! $registration->student_id || $registration->pin_hash || $registration->notificationEmail(), 409);
            $registration->update(['profile' => [...$registration->profile, ...$data]]);

            return $registration;
        });

        return $this->notifyApproved($registration);
    }

    public function approve(Request $request, StudentRegistration $registration): RedirectResponse
    {
        $request->validateWithBag('approval', ['notification_email' => [$registration->notificationEmail() ? 'nullable' : 'required', 'email', 'max:255']], [
            'notification_email.required' => 'Lengkapi email siswa atau wali untuk aktivasi.',
            'notification_email.email' => 'Periksa kembali email penerima notifikasi.',
        ]);
        $result = DB::transaction(function () use ($registration, $request) {
            $entry = StudentRegistration::lockForUpdate()->findOrFail($registration->id);
            abort_if($entry->student_id, 409);

            if (! $entry->kelas->paket?->is_active) {
                return back()->with('registrationError', 'Paket siswa sudah tidak aktif.');
            }

            if (($entry->email && User::where('email', $entry->email)->exists()) ||
                User::where('role', 'siswa')->where('kelas_id', $entry->kelas_id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($entry->name)])->exists()) {
                return back()->with('registrationError', 'Identitas siswa sudah terdaftar. Periksa data siswa.');
            }

            $student = new User([
                'name' => $entry->name,
                'email' => $entry->email_verified_at ? $entry->email : null,
                'password' => str()->random(40),
                'kelas_id' => $entry->kelas_id,
                'role' => 'siswa',
            ]);
            $student->email_verified_at = $entry->email_verified_at;
            $student->save();
            $entry->student_id = $student->id;
            $entry->approved_by = $request->user()->id;
            if (! $entry->notificationEmail() && $request->filled('notification_email')) {
                $entry->profile = [...$entry->profile, 'notification_email' => $request->input('notification_email')];
            }
            $entry->save();

            return $entry;
        });

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return $this->notifyApproved($result);
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return response()->download(resource_path('Template-Siswa-CSBI.xlsx'), 'Template-Siswa-CSBI.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
        ]);

        $name = preg_replace('/\s+/', ' ', trim($validated['name']));
        $kelasId = (int) $validated['kelas_id'];

        $exists = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['name' => 'Siswa dengan nama ini sudah ada di kelas tersebut.'])
                ->withInput();
        }

        User::create([
            'name' => $name,
            'password' => Hash::make(str()->random(16)),
            'role' => 'siswa',
            'kelas_id' => $kelasId,
        ]);

        return redirect()
            ->route('admin.siswa.index')
            ->with('status', 'Siswa ditambahkan');
    }
}
