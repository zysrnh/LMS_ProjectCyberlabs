<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\Ujian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function index(Request $request): View
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mata_pelajaran_id') ?: null;

        $kelasQuery = Kelas::query()->orderBy('nama');
        if ($paketId) {
            $kelasQuery->where('paket_id', $paketId);
        }
        $kelasList = $kelasQuery->get();

        if ($kelasId && ! $kelasList->contains('id', $kelasId)) {
            $kelasId = null;
        }

        $mapelQuery = MataPelajaran::query()->orderBy('nama');
        if ($paketId || $kelasId) {
            $mapelQuery->whereHas('ujian', function ($u) use ($paketId, $kelasId) {
                if ($paketId) {
                    $u->where('paket_id', $paketId);
                }
                if ($kelasId) {
                    $u->where('kelas_id', $kelasId);
                }
            });
        }
        $mapelList = $mapelQuery->get();

        if ($mapelId && ! $mapelList->contains('id', $mapelId)) {
            $mapelId = null;
        }

        $ujianList = Ujian::query()
            ->with(['paket', 'kelas', 'mataPelajaran'])
            ->withCount([
                'soal as pg_count' => fn ($q) => $q->where('tipe', 'pg'),
                'soal as essay_count' => fn ($q) => $q->where('tipe', 'essay'),
                'soal as video_count' => fn ($q) => $q->where('tipe', 'video'),
            ])
            ->when($paketId, fn ($q) => $q->where('paket_id', $paketId))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($mapelId, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->orderBy('paket_id')
            ->orderBy('kelas_id')
            ->orderBy('urutan')
            ->orderBy('mata_pelajaran_id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.ujian.index', [
            'ujianList' => $ujianList,
            'paketList' => Paket::orderBy('nama')->get(),
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'filters' => [
                'paket_id' => $paketId,
                'kelas_id' => $kelasId,
                'mata_pelajaran_id' => $mapelId,
            ],
        ]);
    }

    public function show(Ujian $ujian): View
    {
        $ujian->load([
            'paket',
            'kelas',
            'mataPelajaran',
            'soal.opsi',
        ]);

        $orderedIds = Ujian::query()
            ->orderBy('paket_id')
            ->orderBy('kelas_id')
            ->orderBy('urutan')
            ->orderBy('mata_pelajaran_id')
            ->pluck('id')
            ->values();

        $pos = $orderedIds->search($ujian->id);
        $prevUjian = ($pos !== false && $pos > 0)
            ? Ujian::with(['kelas', 'mataPelajaran'])->find($orderedIds[$pos - 1])
            : null;
        $nextUjian = ($pos !== false && $pos < $orderedIds->count() - 1)
            ? Ujian::with(['kelas', 'mataPelajaran'])->find($orderedIds[$pos + 1])
            : null;

        return view('admin.ujian.show', [
            'ujian' => $ujian,
            'prevUjian' => $prevUjian,
            'nextUjian' => $nextUjian,
        ]);
    }

    public function updateUrutan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'urutan' => ['required', 'array'],
            'urutan.*' => ['required', 'integer', 'min:1'],
        ]);

        foreach ($validated['urutan'] as $ujianId => $urutan) {
            Ujian::where('id', (int) $ujianId)->update([
                'urutan' => (int) $urutan,
            ]);
        }

        return back()->with('status', 'Urutan ujian disimpan');
    }
}
