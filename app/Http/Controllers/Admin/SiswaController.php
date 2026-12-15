<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $kelasId = $request->integer('kelas_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $siswaList = User::query()
            ->where('role', 'siswa')
            ->with(['kelas.paket'])
            ->withCount('attempts')
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($search !== '', fn ($q) => $q->where(function ($u) use ($search) {
                $u->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.siswa.index', [
            'siswaList' => $siswaList,
            'kelasList' => Kelas::with('paket')->orderBy('nama')->get(),
            'filters' => [
                'kelas_id' => $kelasId,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:50', 'unique:users,nis'],
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS ini sudah terdaftar.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
        ]);

        User::create([
            'name' => trim($validated['name']),
            'nis' => trim($validated['nis']),
            'email' => trim($validated['nis']).'@siswa.lms.test',
            'password' => Hash::make(trim($validated['nis'])),
            'role' => 'siswa',
            'kelas_id' => (int) $validated['kelas_id'],
        ]);

        return redirect()
            ->route('admin.siswa.index')
            ->with('status', 'Siswa ditambahkan');
    }
}
