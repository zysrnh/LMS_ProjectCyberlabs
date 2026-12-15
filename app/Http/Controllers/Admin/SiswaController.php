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
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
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
