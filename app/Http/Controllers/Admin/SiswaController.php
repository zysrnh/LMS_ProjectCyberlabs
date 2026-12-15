<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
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
}
