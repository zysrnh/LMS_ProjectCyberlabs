<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Jawaban;
use App\Models\MataPelajaran;
use App\Notifications\StudentNotice;
use App\Services\StudentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilUjianController extends Controller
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

        $kelasList = $paketId
            ? $this->data->classes()->where('paket_id', $paketId)->orderBy('id')->get()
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
            $paketStats = $this->data->attempts()
                ->join('ujian', 'attempt.ujian_id', '=', 'ujian.id')
                ->selectRaw("
                    ujian.paket_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN attempt.status = 'menunggu_penilaian' THEN 1 ELSE 0 END) as menunggu,
                    SUM(CASE WHEN attempt.status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN attempt.status = 'berlangsung' THEN 1 ELSE 0 END) as berlangsung
                ")
                ->groupBy('ujian.paket_id')
                ->get()
                ->keyBy('paket_id');
        } elseif ($stage === 'kelas') {
            $kelasStats = $this->data->attempts()
                ->join('ujian', 'attempt.ujian_id', '=', 'ujian.id')
                ->where('ujian.paket_id', $paketId)
                ->selectRaw("
                    ujian.kelas_id,
                    COUNT(*) as total,
                    SUM(CASE WHEN attempt.status = 'menunggu_penilaian' THEN 1 ELSE 0 END) as menunggu,
                    SUM(CASE WHEN attempt.status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN attempt.status = 'berlangsung' THEN 1 ELSE 0 END) as berlangsung
                ")
                ->groupBy('ujian.kelas_id')
                ->get()
                ->keyBy('kelas_id');
        } elseif ($stage === 'mapel') {
            $ujianCards = $this->data->exams()
                ->with('mataPelajaran')
                ->where('kelas_id', $kelasId)
                ->where('is_active', true)
                ->whereHas('soal')
                ->orderBy('urutan')
                ->orderBy('mata_pelajaran_id')
                ->get();

            $ujianStats = $this->data->attempts()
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
            $attempts = $this->data->attempts()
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
        abort_unless($request->user()->isGuru() || $request->user()->isSuperadmin(), 403);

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

        $attempts = $this->data->attempts()
            ->where('status', 'selesai')
            ->where('is_published', false)
            ->when($paketId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('kelas_id', $kelasId)))
            ->when($mapelId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId)))
            ->with('user')->get();
        $count = $attempts->count();
        $this->data->attempts()->whereKey($attempts->modelKeys())->update(['is_published' => true]);
        foreach ($attempts as $attempt) {
            if ($attempt->user) {
                app(StudentNotifier::class)->send($attempt->user, new StudentNotice(
                    'Nilai ujian tersedia', 'Nilai ujianmu sudah diterbitkan.', route('ujian.nilai', [], false), 'grade',
                ));
            }
        }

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
        if ($attempt->is_published && $attempt->user) {
            app(StudentNotifier::class)->send($attempt->user, new StudentNotice(
                'Nilai ujian tersedia', 'Nilai ujianmu sudah diterbitkan.', route('ujian.nilai', [], false), 'grade',
            ));
        }

        return back()->with('status', $attempt->is_published ? 'Nilai diterbitkan' : 'Publikasi dibatalkan');
    }

    public function destroy(Attempt $attempt): RedirectResponse
    {
        $userId = (int) $attempt->user_id;
        $ujianId = (int) $attempt->ujian_id;

        $attempt->jawaban()->delete();
        $attempt->delete();

        $hasOtherCompleted = Attempt::query()
            ->where('user_id', $userId)
            ->where('ujian_id', $ujianId)
            ->whereIn('status', ['selesai', 'menunggu_penilaian'])
            ->exists();

        if (! $hasOtherCompleted) {
            app(\App\Services\LearningPointService::class)->revoke(
                $userId,
                \App\Models\PointTransaction::TYPE_EXAM_COMPLETED,
                \App\Models\Ujian::class,
                $ujianId,
                'Ujian direset oleh admin'
            );
        }

        return redirect()
            ->route('admin.hasil.index')
            ->with('status', 'Ujian siswa berhasil direset dan dapat dikerjakan ulang');
    }

    public function export(Request $request): StreamedResponse
    {
        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $mapelId = $request->integer('mata_pelajaran_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $attempts = $this->data->attempts()
            ->with(['user', 'ujian.paket', 'ujian.kelas', 'ujian.mataPelajaran'])
            ->when($paketId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('paket_id', $paketId)))
            ->when($kelasId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('kelas_id', $kelasId)))
            ->when($mapelId, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId)))
            ->when($search !== '', fn ($q) => $q->whereHas('user', function ($u) use ($search) {
                $u->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            }))
            ->orderByDesc('updated_at')
            ->get();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Segoe UI')->setSize(11);
        $spreadsheet->removeSheetByIndex(0);

        $usedTitles = [];
        $makeSheetTitle = function (string $raw) use (&$usedTitles): string {
            $clean = trim(str_replace(['\\', '/', '?', '*', ':', '[', ']'], '-', $raw));
            if ($clean === '') {
                $clean = 'Sheet';
            }
            $base = mb_substr($clean, 0, 31);
            $title = $base;
            $suffix = 2;
            while (in_array(mb_strtolower($title), $usedTitles, true)) {
                $tag = " ({$suffix})";
                $title = mb_substr($base, 0, 31 - mb_strlen($tag)) . $tag;
                $suffix++;
            }
            $usedTitles[] = mb_strtolower($title);

            return $title;
        };

        $timestamp = now()->format('d/m/Y H:i');

        if (! $paketId && $search === '') {
            // Semua Paket: Ringkasan + per Paket (Paket A, Paket B, Paket C)
            $summarySheet = new Worksheet($spreadsheet, $makeSheetTitle('Semua Hasil'));
            $spreadsheet->addSheet($summarySheet);
            $this->populateHasilSheet(
                $summarySheet,
                'LAPORAN HASIL UJIAN — SEMUA PAKET',
                "Total Data: {$attempts->count()}   |   Diekspor: {$timestamp}",
                $attempts
            );

            $pakets = $this->data->packages()->orderBy('nama')->get();
            foreach ($pakets as $paket) {
                $rows = $attempts->filter(fn ($a) => $a->ujian?->paket_id === $paket->id)->values();
                $sheet = new Worksheet($spreadsheet, $makeSheetTitle($paket->nama));
                $spreadsheet->addSheet($sheet);
                $this->populateHasilSheet(
                    $sheet,
                    'LAPORAN HASIL UJIAN — ' . mb_strtoupper($paket->nama),
                    "Paket: {$paket->nama}   |   Total Data: {$rows->count()}   |   Diekspor: {$timestamp}",
                    $rows
                );
            }
        } elseif ($paketId && ! $kelasId && $search === '') {
            // Filter 1 Paket: pisah per Kelas
            $paket = $this->data->packages()->find($paketId);
            $paketNama = $paket?->nama ?? 'Paket';
            $kelasList = $this->data->classes()->where('paket_id', $paketId)->orderBy('id')->get();

            foreach ($kelasList as $kelas) {
                $rows = $attempts->filter(fn ($a) => $a->ujian?->kelas_id === $kelas->id)->values();
                $sheet = new Worksheet($spreadsheet, $makeSheetTitle($kelas->nama));
                $spreadsheet->addSheet($sheet);
                $this->populateHasilSheet(
                    $sheet,
                    'LAPORAN HASIL UJIAN — ' . mb_strtoupper("{$paketNama} · {$kelas->nama}"),
                    "Paket: {$paketNama}   |   Kelas: {$kelas->nama}   |   Total Data: {$rows->count()}   |   Diekspor: {$timestamp}",
                    $rows
                );
            }
        } elseif ($kelasId && ! $mapelId && $search === '') {
            // Filter 1 Kelas: pisah per Mata Pelajaran
            $kelas = $this->data->classes()->with('paket')->find($kelasId);
            $kelasNama = $kelas?->nama ?? 'Kelas';
            $paketNama = $kelas?->paket?->nama ?? '';

            $grouped = $attempts->groupBy(fn ($a) => $a->ujian?->mataPelajaran?->nama ?? 'Lainnya');
            if ($grouped->isEmpty()) {
                $sheet = new Worksheet($spreadsheet, $makeSheetTitle($kelasNama));
                $spreadsheet->addSheet($sheet);
                $this->populateHasilSheet(
                    $sheet,
                    'LAPORAN HASIL UJIAN — ' . mb_strtoupper("{$paketNama} · {$kelasNama}"),
                    "Kelas: {$kelasNama}   |   Total Data: 0   |   Diekspor: {$timestamp}",
                    collect()
                );
            } else {
                foreach ($grouped as $mapelNama => $rows) {
                    $sheet = new Worksheet($spreadsheet, $makeSheetTitle((string) $mapelNama));
                    $spreadsheet->addSheet($sheet);
                    $this->populateHasilSheet(
                        $sheet,
                        'LAPORAN HASIL UJIAN — ' . mb_strtoupper("{$kelasNama} · {$mapelNama}"),
                        "Paket: {$paketNama}   |   Kelas: {$kelasNama}   |   Mapel: {$mapelNama}   |   Total: {$rows->count()}   |   Diekspor: {$timestamp}",
                        $rows->values()
                    );
                }
            }
        } else {
            // Filter spesifik Mapel atau Pencarian
            $sheetName = $mapelId ? (MataPelajaran::find($mapelId)?->nama ?? 'Hasil Ujian') : 'Hasil Pencarian';
            $sheet = new Worksheet($spreadsheet, $makeSheetTitle($sheetName));
            $spreadsheet->addSheet($sheet);
            $this->populateHasilSheet(
                $sheet,
                'LAPORAN HASIL UJIAN — ' . mb_strtoupper($sheetName),
                "Total Data: {$attempts->count()}   |   Diekspor: {$timestamp}",
                $attempts
            );
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'hasil-ujian-csbi-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function populateHasilSheet(Worksheet $sheet, string $title, string $subtitle, $attempts): void
    {
        $sheet->setShowGridlines(true);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '1B2559']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells('A2:M2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10.5, 'color' => ['rgb' => '64748B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(10);

        $headers = [
            'No',
            'Nama Siswa',
            'NIS',
            'Paket',
            'Kelas',
            'Mata Pelajaran',
            'Nilai PG',
            'Nilai Essay',
            'Nilai Akhir',
            'Status Pengerjaan',
            'Status Terbit',
            'Waktu Mulai',
            'Waktu Selesai',
        ];

        $headerRow = 4;
        $sheet->fromArray($headers, null, "A{$headerRow}");
        $sheet->getStyle("A{$headerRow}:M{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11.5, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1860C3'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1860C3']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $sorted = $attempts
            ->sortBy(fn ($a) => sprintf(
                '%05d-%05d-%s',
                $a->ujian?->kelas_id ?? 0,
                $a->ujian?->mata_pelajaran_id ?? 0,
                mb_strtolower($a->user?->name ?? '')
            ))
            ->values();

        $grouped = $sorted->groupBy(fn ($a) => ($a->ujian?->kelas_id ?? 0) . '-' . ($a->ujian?->mata_pelajaran_id ?? 0));

        $row = $headerRow + 1;
        $no = 1;

        foreach ($grouped as $groupRows) {
            $first = $groupRows->first();
            $kelasNama = $first->ujian?->kelas?->nama ?? '-';
            $mapelNama = $first->ujian?->mataPelajaran?->nama ?? '-';

            $sheet->setCellValue("A{$row}", "{$kelasNama} — {$mapelNama} ({$groupRows->count()} peserta)");
            $sheet->mergeCells("A{$row}:M{$row}");
            $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1860C3']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'EEF5FC'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D6E4F5']],
                ],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(25);
            $row++;

            foreach ($groupRows->values() as $idx => $attempt) {
                $statusLabel = match ($attempt->status) {
                    'selesai' => 'Selesai',
                    'berlangsung' => 'Berlangsung',
                    default => 'Menunggu Penilaian',
                };

                $sheet->fromArray([
                    $no++,
                    $attempt->user?->name ?? '-',
                    $attempt->user?->nis ?? '-',
                    $attempt->ujian?->paket?->nama ?? '-',
                    $kelasNama,
                    $mapelNama,
                    $attempt->nilai_pg !== null ? (float) $attempt->nilai_pg : null,
                    $attempt->nilai_essay !== null ? (float) $attempt->nilai_essay : null,
                    $attempt->nilai_akhir !== null ? (float) $attempt->nilai_akhir : null,
                    $statusLabel,
                    $attempt->is_published ? 'Terbit' : 'Belum Terbit',
                    $attempt->started_at ? $attempt->started_at->format('d/m/Y H:i') : '-',
                    $attempt->submitted_at ? $attempt->submitted_at->format('d/m/Y H:i') : '-',
                ], null, "A{$row}");

                $rowStyle = [
                    'font' => ['size' => 11, 'color' => ['rgb' => '1E293B']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5ECF6']],
                    ],
                ];
                if ($idx % 2 === 1) {
                    $rowStyle['fill'] = [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F8FAFC'],
                    ];
                }
                $sheet->getStyle("A{$row}:M{$row}")->applyFromArray($rowStyle);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$row}:I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("G{$row}:I{$row}")->getNumberFormat()->setFormatCode('0.0');
                $sheet->getStyle("I{$row}")->getFont()->setBold(true);
                $sheet->getStyle("J{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Status Pengerjaan color coding
                $statusColors = match ($attempt->status) {
                    'selesai' => ['bg' => 'ECFDF3', 'fg' => '15803D'],
                    'berlangsung' => ['bg' => 'FFF6E8', 'fg' => 'B45309'],
                    default => ['bg' => 'EEF5FC', 'fg' => '1860C3'],
                };
                $sheet->getStyle("J{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => $statusColors['fg']]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $statusColors['bg']]],
                ]);

                // Status Terbit color coding
                $pubColors = $attempt->is_published
                    ? ['bg' => 'ECFDF3', 'fg' => '15803D']
                    : ['bg' => 'F1F5F9', 'fg' => '64748B'];
                $sheet->getStyle("K{$row}")->applyFromArray([
                    'font' => ['bold' => $attempt->is_published, 'size' => 10.5, 'color' => ['rgb' => $pubColors['fg']]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $pubColors['bg']]],
                ]);

                $sheet->getRowDimension($row)->setRowHeight(26);
                $row++;
            }
        }

        if ($sorted->isEmpty()) {
            $sheet->setCellValue("A{$row}", 'Belum ada data hasil ujian untuk kategori ini.');
            $sheet->mergeCells("A{$row}:M{$row}");
            $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 11, 'color' => ['rgb' => '64748B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5ECF6']]],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(30);
        }

        $minWidths = [
            'A' => 6,
            'B' => 24,
            'C' => 14,
            'D' => 12,
            'E' => 12,
            'F' => 24,
            'G' => 12,
            'H' => 13,
            'I' => 13,
            'J' => 22,
            'K' => 15,
            'L' => 19,
            'M' => 19,
        ];
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(false);
            $sheet->getColumnDimension($col)->setWidth($minWidths[$col]);
        }
        $sheet->freezePane('A5');
    }
}
