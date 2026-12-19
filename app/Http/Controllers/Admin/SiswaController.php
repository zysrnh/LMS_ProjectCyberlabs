<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $paketList = Paket::withCount('kelas')->orderBy('nama')->get();
        $selectedPaket = $paketId ? $paketList->firstWhere('id', $paketId) : null;
        if ($paketId && ! $selectedPaket) {
            $paketId = null;
        }

        $kelasInPaket = $paketId
            ? Kelas::where('paket_id', $paketId)->orderBy('id')->get()
            : collect();

        $selectedKelas = $kelasId ? $kelasInPaket->firstWhere('id', $kelasId) : null;
        if (! $selectedPaket && $kelasId) {
            $selectedKelas = Kelas::with('paket')->find($kelasId);
            if ($selectedKelas) {
                $selectedPaket = $selectedKelas->paket;
                $paketId = $selectedPaket?->id;
                $kelasInPaket = $paketId ? Kelas::where('paket_id', $paketId)->orderBy('id')->get() : collect();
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
            $paketSiswaCounts = User::query()
                ->join('kelas', 'users.kelas_id', '=', 'kelas.id')
                ->where('users.role', 'siswa')
                ->selectRaw('kelas.paket_id, COUNT(*) as total')
                ->groupBy('kelas.paket_id')
                ->pluck('total', 'paket_id');
        } elseif ($stage === 'kelas') {
            $kelasSiswaCounts = User::query()
                ->where('role', 'siswa')
                ->whereIn('kelas_id', $kelasInPaket->pluck('id'))
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');
        }

        $siswaList = User::query()
            ->where('role', 'siswa')
            ->with(['kelas.paket'])
            ->withCount('attempts')
            ->when($paketId && ! $kelasId, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($stage === 'siswa' ? 8 : 5)
            ->withQueryString();

        return view('admin.siswa.index', [
            'pending' => $request->user()->isAdmin() && $stage === 'paket'
                ? StudentRegistration::with('kelas.paket')->whereNull('student_id')->oldest()->paginate(5, ['*'], 'pendaftaran')
                : null,
            'stage' => $stage,
            'siswaList' => $siswaList,
            'paketList' => $paketList,
            'kelasInPaket' => $kelasInPaket,
            'paketSiswaCounts' => $paketSiswaCounts,
            'kelasSiswaCounts' => $kelasSiswaCounts,
            'selectedPaket' => $selectedPaket,
            'selectedKelas' => $selectedKelas,
            'kelasList' => Kelas::with('paket')->orderBy('id')->get(),
            'filters' => [
                'paket_id' => $paketId,
                'kelas_id' => $kelasId,
                'q' => $search,
            ],
        ]);
    }

    public function approve(Request $request, StudentRegistration $registration): RedirectResponse
    {
        return DB::transaction(function () use ($registration, $request) {
            $entry = StudentRegistration::lockForUpdate()->findOrFail($registration->id);
            abort_if($entry->student_id || ! $entry->email_verified_at, 409);

            if (! $entry->kelas->paket?->is_active) {
                return back()->with('registrationError', 'Paket siswa sudah tidak aktif.');
            }

            if (User::where('email', $entry->email)->exists() ||
                User::where('role', 'siswa')->where('kelas_id', $entry->kelas_id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($entry->name)])->exists()) {
                return back()->with('registrationError', 'Email atau nama di kelas ini sudah terdaftar. Periksa data siswa.');
            }

            $student = new User([
                'name' => $entry->name,
                'email' => $entry->email,
                'password' => str()->random(40),
                'kelas_id' => $entry->kelas_id,
                'role' => 'siswa',
            ]);
            $student->email_verified_at = $entry->email_verified_at;
            $student->save();
            $entry->student_id = $student->id;
            $entry->approved_by = $request->user()->id;
            $entry->save();

            return to_route('admin.siswa.index')->with('status', 'Pendaftaran siswa disetujui.');
        });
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
