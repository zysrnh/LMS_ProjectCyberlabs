<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HasilUjianController extends Controller
{
    public function index(Request $request): View
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mata_pelajaran_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $paketList = Paket::withCount('kelas')->orderBy('nama')->get();
        $selectedPaket = $paketId ? $paketList->firstWhere('id', $paketId) : null;
        if ($paketId && ! $selectedPaket) {
            $paketId = null;
        }

        $kelasList = $paketId
            ? Kelas::where('paket_id', $paketId)->orderBy('id')->get()
            : collect();

        $selectedKelas = $kelasId ? $kelasList->firstWhere('id', $kelasId) : null;
        if ($kelasId && ! $selectedKelas) {
            $kelasId = null;
        }

        $mapelList = ($paketId && $kelasId)
            ? MataPelajaran::query()
                ->whereHas('ujian', fn ($u) => $u->where('kelas_id', $kelasId)->where('is_active', true))
                ->orderBy('nama')
                ->get()
            : collect();

        $selectedMapel = $mapelId ? $mapelList->firstWhere('id', $mapelId) : null;
        if ($mapelId && ! $selectedMapel) {
            $mapelId = null;
        }

        $stage = 'paket';
        if ($search !== '' || ($paketId && $kelasId && $mapelId)) {
            $stage = 'attempts';
        } elseif ($paketId && $kelasId) {
            $stage = 'mapel';
        } elseif ($paketId) {
            $stage = 'kelas';
        }

        $paketStats = collect();
        $kelasStats = collect();
        $ujianCards = collect();
        $ujianStats = collect();
        $attempts = null;

        if ($stage === 'paket') {
            $paketStats = Attempt::query()
                ->join('ujian', 'attempts.ujian_id', '=', 'ujian.id')
                ->selectRaw("
                    ujian.paket_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN attempts.status = 'menunggu_penilaian' THEN 1 ELSE 0 END) as menunggu,
                    SUM(CASE WHEN attempts.status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN attempts.status = 'berlangsung' THEN 1 ELSE 0 END) as berlangsung
                ")
                ->groupBy('ujian.paket_id')
                ->get()
                ->keyBy('paket_id');
        } elseif ($stage === 'kelas') {
            $kelasStats = Attempt::query()
                ->join('ujian', 'attempts.ujian_id', '=', 'ujian.id')
                ->where('ujian.paket_id', $paketId)
                ->selectRaw("
                    ujian.kelas_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN attempts.status = 'menunggu_penilaian' THEN 1 ELSE 0 END) as menunggu,
                    SUM(CASE WHEN attempts.status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN attempts.status = 'berlangsung' THEN 1 ELSE 0 END) as berlangsung
                ")
                ->groupBy('ujian.kelas_id')
                ->get()
                ->keyBy('kelas_id');
        } elseif ($stage === 'mapel') {
            $ujianCards = \App\Models\Ujian::query()
                ->with('mataPelajaran')
                ->where('kelas_id', $kelasId)
                ->where('is_active', true)
                ->whereHas('soal')
                ->orderBy('urutan')
                ->orderBy('mata_pelajaran_id')
                ->get();

            $ujianStats = Attempt::query()
                ->whereIn('ujian_id', $ujianCards->pluck('id'))
                ->selectRaw("
                    ujian_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'menunggu_penilaian' THEN 1 ELSE 0 END) as menunggu,
                    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN status = 'berlangsung' THEN 1 ELSE 0 END) as berlangsung
                ")
                ->groupBy('ujian_id')
                ->get()
                ->keyBy('ujian_id');
        } else {
            $attempts = Attempt::query()
                ->with(['user', 'ujian.paket', 'ujian.kelas', 'ujian.mataPelajaran'])
                ->when($paketId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('paket_id', $paketId)))
                ->when($kelasId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('kelas_id', $kelasId)))
                ->when($mapelId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId)))
                ->when($search !== '', fn ($q) => $q->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                }))
                ->orderByDesc('updated_at')
                ->paginate(6)
                ->withQueryString();
        }

        return view('admin.hasil.index', [
            'stage' => $stage,
            'attempts' => $attempts,
            'paketList' => $paketList,
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'ujianCards' => $ujianCards,
            'paketStats' => $paketStats,
            'kelasStats' => $kelasStats,
            'ujianStats' => $ujianStats,
            'selectedPaket' => $selectedPaket,
            'selectedKelas' => $selectedKelas,
            'selectedMapel' => $selectedMapel,
            'filters' => [
                'paket_id' => $paketId,
                'kelas_id' => $kelasId,
                'mata_pelajaran_id' => $mapelId,
                'q' => $search,
            ],
        ]);
    }

    public function show(Attempt $attempt): View
    {
        $attempt->load([
            'user',
            'ujian.paket',
            'ujian.kelas',
            'ujian.mataPelajaran',
            'ujian.soal.opsi',
            'jawaban.opsi',
        ]);

        $jawabanBySoal = $attempt->jawaban->keyBy('soal_id');

        return view('admin.hasil.show', [
            'attempt' => $attempt,
            'jawabanBySoal' => $jawabanBySoal,
        ]);
    }

    public function nilaiEssay(Request $request, Attempt $attempt): RedirectResponse
    {
        $attempt->load(['ujian.soal.opsi', 'jawaban']);

        $manualSoal = $attempt->ujian->soal->whereIn('tipe', ['essay', 'video']);

        $rules = [];
        foreach ($manualSoal as $soal) {
            $rules["skor.{$soal->id}"] = ['nullable', 'numeric', 'min:0', 'max:'.$soal->bobot];
        }

        $validated = $request->validate($rules);
        $skorInput = $validated['skor'] ?? [];

        DB::transaction(function () use ($attempt, $manualSoal, $skorInput, $request) {
            foreach ($manualSoal as $soal) {
                if (! array_key_exists($soal->id, $skorInput)) {
                    continue;
                }

                $nilai = $skorInput[$soal->id];

                Jawaban::updateOrCreate(
                    [
                        'attempt_id' => $attempt->id,
                        'soal_id' => $soal->id,
                    ],
                    [
                        'skor' => $nilai !== null && $nilai !== '' ? (float) $nilai : null,
                        'dinilai_oleh' => $request->user()->id,
                    ]
                );
            }

            $attempt->load('jawaban.opsi');
            $jawabanBySoal = $attempt->jawaban->keyBy('soal_id');

            $nilaiPg = 0.0;
            foreach ($attempt->ujian->soal->where('tipe', 'pg') as $soalPg) {
                $jawab = $jawabanBySoal->get($soalPg->id);
                if ($jawab && $jawab->opsi && $jawab->opsi->is_benar) {
                    $nilaiPg += (float) $soalPg->bobot;
                }
            }

            $nilaiEssay = 0.0;
            $semuaDinilai = true;
            foreach ($manualSoal as $soalManual) {
                $jawab = $jawabanBySoal->get($soalManual->id);
                if (! $jawab || $jawab->skor === null) {
                    $semuaDinilai = false;
                } else {
                    $nilaiEssay += (float) $jawab->skor;
                }
            }

            $totalBobot = (float) $attempt->ujian->soal->sum('bobot');
            $nilaiAkhir = $totalBobot > 0
                ? round((($nilaiPg + $nilaiEssay) / $totalBobot) * 100, 2)
                : 0.0;

            $status = $attempt->status;
            if ($status !== 'berlangsung') {
                $status = $semuaDinilai ? 'selesai' : 'menunggu_penilaian';
            }

            $attempt->update([
                'nilai_pg' => $nilaiPg,
                'nilai_essay' => $nilaiEssay,
                'nilai_akhir' => $nilaiAkhir,
                'status' => $status,
            ]);
        });

        return redirect()
            ->route('admin.hasil.show', $attempt)
            ->with('status', 'Tersimpan');
    }

    public function publishAll(Request $request): RedirectResponse
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mata_pelajaran_id') ?: null;

        $count = Attempt::query()
            ->where('status', 'selesai')
            ->where('is_published', false)
            ->when($paketId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('kelas_id', $kelasId)))
            ->when($mapelId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId)))
            ->update(['is_published' => true]);

        return back()->with('status', $count > 0 ? "{$count} nilai diterbitkan" : 'Semua nilai selesai sudah diterbitkan');
    }

    public function togglePublish(Attempt $attempt): RedirectResponse
    {
        if ($attempt->status === 'berlangsung') {
            return back()->with('status', 'Ujian masih berlangsung');
        }

        $attempt->update([
            'is_published' => ! $attempt->is_published,
        ]);

        return back()->with('status', $attempt->is_published ? 'Nilai diterbitkan' : 'Publikasi dibatalkan');
    }
}
