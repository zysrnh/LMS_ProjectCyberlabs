<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\OpsiSoal;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function __construct(private AdminData $data) {}

    public function index(Request $request): View
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mata_pelajaran_id') ?: null;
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
        if ($search !== '' || $mapelId || ($paketId && $kelasId)) {
            $stage = 'ujian';
        } elseif ($paketId) {
            $stage = 'kelas';
        }

        $paketUjianCounts = collect();
        $kelasUjianCounts = collect();
        $ujianList = null;

        if ($stage === 'paket') {
            $paketUjianCounts = $this->data->exams()
                ->selectRaw('paket_id, COUNT(*) as total')
                ->groupBy('paket_id')
                ->pluck('total', 'paket_id');
        } elseif ($stage === 'kelas') {
            $kelasUjianCounts = $this->data->exams()
                ->whereIn('kelas_id', $kelasInPaket->pluck('id'))
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');
        } else {
            $ujianList = $this->data->exams()
                ->with(['paket', 'kelas', 'mataPelajaran'])
                ->withCount([
                    'soal as pg_count' => fn ($q) => $q->where('tipe', 'pg'),
                    'soal as essay_count' => fn ($q) => $q->where('tipe', 'essay'),
                    'soal as video_count' => fn ($q) => $q->where('tipe', 'video'),
                ])
                ->when($paketId, fn ($q) => $q->where('paket_id', $paketId))
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
                ->when($mapelId, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->whereHas('mataPelajaran', fn ($m) => $m->where('nama', 'like', "%{$search}%"))
                            ->orWhereHas('kelas', fn ($k) => $k->where('nama', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('paket_id')
                ->orderBy('kelas_id')
                ->orderBy('urutan')
                ->orderBy('mata_pelajaran_id')
                ->paginate(6)
                ->withQueryString();
        }

        return view('admin.ujian.index', [
            'stage' => $stage,
            'ujianList' => $ujianList,
            'paketList' => $paketList,
            'kelasInPaket' => $kelasInPaket,
            'paketUjianCounts' => $paketUjianCounts,
            'kelasUjianCounts' => $kelasUjianCounts,
            'selectedPaket' => $selectedPaket,
            'selectedKelas' => $selectedKelas,
            'filters' => [
                'paket_id' => $paketId,
                'kelas_id' => $kelasId,
                'mata_pelajaran_id' => $mapelId,
                'q' => $search,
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

        $orderedIds = $this->data->exams()
            ->orderBy('paket_id')
            ->orderBy('kelas_id')
            ->orderBy('urutan')
            ->orderBy('mata_pelajaran_id')
            ->pluck('id')
            ->values();

        $pos = $orderedIds->search($ujian->id);
        $prevUjian = ($pos !== false && $pos > 0)
            ? $this->data->exams()->with(['kelas', 'mataPelajaran'])->find($orderedIds[$pos - 1])
            : null;
        $nextUjian = ($pos !== false && $pos < $orderedIds->count() - 1)
            ? $this->data->exams()->with(['kelas', 'mataPelajaran'])->find($orderedIds[$pos + 1])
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
            'durasi' => ['nullable', 'array'],
            'durasi.*' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        $ids = array_keys($validated['urutan']);
        abort_unless($this->data->exams()->whereKey($ids)->count() === count($ids), 403);

        foreach ($validated['urutan'] as $ujianId => $urutan) {
            $data = ['urutan' => (int) $urutan];
            if (isset($validated['durasi'][$ujianId])) {
                $data['durasi_menit'] = (int) $validated['durasi'][$ujianId];
            }
            $this->data->exams()->where('id', (int) $ujianId)->update($data);
        }

        return back()->with('status', 'Pengaturan urutan & durasi ujian disimpan');
    }

    public function updateSoal(Request $request, Ujian $ujian, Soal $soal): RedirectResponse
    {
        if ($soal->ujian_id !== $ujian->id) {
            abort(404);
        }

        $rules = [
            'pertanyaan' => ['required', 'string'],
            'bobot' => ['required', 'numeric', 'min:0.1', 'max:100'],
        ];

        if ($soal->tipe === 'pg') {
            $rules['opsi'] = ['required', 'array', 'min:2'];
            $rules['opsi.*'] = ['required', 'string'];
            $rules['kunci_opsi_id'] = ['required', 'integer'];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($soal, $validated) {
            $soal->update([
                'pertanyaan' => trim($validated['pertanyaan']),
                'bobot' => (float) $validated['bobot'],
            ]);

            if ($soal->tipe === 'pg') {
                $kunciId = (int) $validated['kunci_opsi_id'];
                foreach ($validated['opsi'] as $opsiId => $teks) {
                    OpsiSoal::where('id', (int) $opsiId)
                        ->where('soal_id', $soal->id)
                        ->update([
                            'teks' => trim($teks),
                            'is_benar' => ((int) $opsiId) === $kunciId,
                        ]);
                }
            }
        });

        return back()->with('status', 'Soal berhasil diperbarui');
    }
}
