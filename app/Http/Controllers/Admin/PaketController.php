<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\Paket;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function index(): View
    {
        $paketList = Paket::query()
            ->with(['kelas' => fn ($q) => $q->withCount(['ujian', 'siswa'])->orderBy('nama')])
            ->orderBy('nama')
            ->get();

        $mapelList = MataPelajaran::query()
            ->withCount('ujian')
            ->orderBy('nama')
            ->get();

        return view('admin.paket.index', [
            'paketList' => $paketList,
            'mapelList' => $mapelList,
        ]);
    }
}
