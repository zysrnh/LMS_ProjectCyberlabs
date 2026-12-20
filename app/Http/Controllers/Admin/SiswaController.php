<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function index(Request $request): View
    {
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
            ->with(['kelas.paket'])
            ->withCount(['attempts' => fn ($query) => $query->whereIn('ujian_id', $this->data->exams()->select('id'))])
            ->when($paketId && ! $kelasId, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')->orderBy('id')
            ->paginate($stage === 'siswa' ? 8 : 5)
            ->withQueryString();

        return view('admin.siswa.index', [
            'awaitingActivation' => $request->user()->isAdmin() && $stage === 'paket'
                ? StudentRegistration::whereNotNull('student_id')->whereNull('pin_hash')
                    ->orderByRaw('CASE WHEN activation_requested_at IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('activation_requested_at')->latest('id')->paginate(5, ['*'], 'aktivasi')->withQueryString()
                : null,
            'pending' => $request->user()->isAdmin() && $stage === 'paket'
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
        $response = to_route('admin.siswa.index');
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
