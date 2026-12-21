<?php

namespace App\Services;

use App\Models\Attendance;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRecapWorkbook
{
    public function download(
        Collection $people,
        Collection $dailyRecords,
        Collection $sessionRecords,
        string $tab,
        string $from,
        string $to,
        string $classLabel
    ): StreamedResponse {
        $rows = collect();

        foreach ($dailyRecords as $record) {
            $rows->push([
                'date' => $record->attendance_date->toDateString(),
                'type' => 'Harian',
                'class' => $record->kelas?->paket?->nama && $record->kelas?->nama
                    ? $record->kelas->paket->nama.' · '.$record->kelas->nama : '-',
                'subject' => 'Kehadiran harian',
                'time' => $record->checked_in_at?->timezone('Asia/Jakarta')->format('H:i').' WIB',
                'user_id' => $record->user_id,
                'name' => $record->user?->name ?? '-',
                'status' => $record->status,
            ]);
        }

        foreach ($sessionRecords as $record) {
            $session = $record->session;
            $rows->push([
                'date' => $session->scheduled_on->toDateString(),
                'type' => 'Sesi',
                'class' => $session->kelas?->paket?->nama && $session->kelas?->nama
                    ? $session->kelas->paket->nama.' · '.$session->kelas->nama : '-',
                'subject' => $session->subject?->nama ?? '-',
                'time' => substr($session->starts_at, 0, 5).' WIB',
                'user_id' => $record->user_id,
                'name' => $record->user?->name ?? '-',
                'status' => $record->status,
            ]);
        }

        $rows = $rows->sortBy(['date', 'name', 'time'])->values();
        $summary = $people->map(function ($person) use ($rows): array {
            $personRows = $rows->where('user_id', $person->id);
            $total = $personRows->count();

            return [
                'user_id' => $person->id,
                'name' => $person->name,
                'hadir' => $personRows->where('status', 'hadir')->count(),
                'izin' => $personRows->where('status', 'izin')->count(),
                'sakit' => $personRows->where('status', 'sakit')->count(),
                'alpa' => $personRows->where('status', 'alpa')->count(),
                'total' => $total,
                'percentage' => $total > 0 ? round($personRows->where('status', 'hadir')->count() / $total * 100) : 0,
            ];
        });

        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Segoe UI')->setSize(10);
        $summarySheet = $book->getActiveSheet();
        $summarySheet->setTitle('Ringkasan');
        $this->buildSummary($summarySheet, $summary, $rows, $tab, $from, $to, $classLabel);

        $detailSheet = $book->createSheet();
        $detailSheet->setTitle('Detail');
        $this->buildDetail($detailSheet, $rows, $tab, $from, $to, $classLabel);

        $guideSheet = $book->createSheet();
        $guideSheet->setTitle('Petunjuk');
        $this->buildGuide($guideSheet);
        $book->setActiveSheetIndex(0);

        $filename = 'rekap-absensi-'.$tab.'-'.$from.'-sampai-'.$to.'.xlsx';

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function buildSummary($sheet, Collection $summary, Collection $rows, string $tab, string $from, string $to, string $classLabel): void
    {
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', 'CSBI  |  REKAP ABSENSI');
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A2', 'Periode');
        $sheet->setCellValue('B2', $from.' sampai '.$to);
        $sheet->setCellValue('A3', 'Jenis');
        $sheet->setCellValue('B3', ucfirst($tab));
        $sheet->setCellValue('D2', 'Kelas');
        $sheet->setCellValue('E2', $classLabel);
        $sheet->setCellValue('D3', 'Total catatan');
        $sheet->setCellValue('E3', $rows->count());
        $sheet->fromArray(['ID Pengguna', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Total', 'Kehadiran'], null, 'A5');
        $this->styleTitle($sheet, 'A1:H1');
        $this->styleMeta($sheet, 'A2:E3');
        $this->styleHeader($sheet, 'A5:H5');

        $row = 6;
        foreach ($summary as $item) {
            $sheet->fromArray([$item['user_id'], $item['name'], $item['hadir'], $item['izin'], $item['sakit'], $item['alpa'], $item['total'], $item['percentage'].'%'], null, 'A'.$row);
            $sheet->getStyle('A'.$row.':H'.$row)->applyFromArray([
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $row % 2 === 0 ? 'F4F8FD' : 'FFFFFF']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE6F2']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('C'.$row.':G'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }
        $sheet->setAutoFilter('A5:H'.max(5, $row - 1));
        $sheet->freezePane('A6');
        $this->statusConditionalFormatting($sheet, 'C6:F'.max(6, $row - 1));
        foreach (['A' => 16, 'B' => 34, 'C' => 12, 'D' => 12, 'E' => 12, 'F' => 12, 'G' => 12, 'H' => 16] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 5);
    }

    private function buildDetail($sheet, Collection $rows, string $tab, string $from, string $to, string $classLabel): void
    {
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', 'CSBI  |  DETAIL ABSENSI');
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A2', 'Periode');
        $sheet->setCellValue('B2', $from.' sampai '.$to);
        $sheet->setCellValue('D2', 'Kelas');
        $sheet->setCellValue('E2', $classLabel);
        $sheet->setCellValue('A3', 'Jenis');
        $sheet->setCellValue('B3', ucfirst($tab));
        $sheet->fromArray(['Tanggal', 'Jenis', 'Kelas', 'Mata Pelajaran', 'Jam', 'ID Pengguna', 'Nama', 'Status'], null, 'A5');
        $this->styleTitle($sheet, 'A1:H1');
        $this->styleMeta($sheet, 'A2:E3');
        $this->styleHeader($sheet, 'A5:H5');

        $row = 6;
        foreach ($rows as $item) {
            $sheet->fromArray([$item['date'], $item['type'], $item['class'], $item['subject'], $item['time'], $item['user_id'], $item['name'], Attendance::STATUSES[$item['status']] ?? $item['status']], null, 'A'.$row);
            $sheet->getStyle('A'.$row.':H'.$row)->applyFromArray([
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $row % 2 === 0 ? 'F4F8FD' : 'FFFFFF']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE6F2']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $row++;
        }
        $sheet->setAutoFilter('A5:H'.max(5, $row - 1));
        $sheet->freezePane('A6');
        $this->statusConditionalFormatting($sheet, 'H6:H'.max(6, $row - 1));
        foreach (['A' => 16, 'B' => 12, 'C' => 25, 'D' => 26, 'E' => 12, 'F' => 16, 'G' => 34, 'H' => 14] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 5);
    }

    private function buildGuide($sheet): void
    {
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', 'CSBI  |  PETUNJUK REKAP ABSENSI');
        $sheet->mergeCells('A1:B1');
        $this->styleTitle($sheet, 'A1:B1');
        foreach ([
            ['Periode', 'Ringkasan mengambil semua catatan absensi pada rentang tanggal yang dipilih.'],
            ['Ringkasan', 'Satu baris berisi total Hadir, Izin, Sakit, Alpa, dan persentase Hadir setiap pengguna.'],
            ['Detail', 'Satu baris berisi satu catatan absensi Harian atau Sesi.'],
            ['Status', 'Warna status mengikuti warna status di LMS.'],
        ] as $index => [$label, $description]) {
            $row = $index + 3;
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $description);
            $sheet->getRowDimension($row)->setRowHeight(26);
        }
        $sheet->getStyle('A3:A6')->getFont()->setBold(true);
        $sheet->getStyle('A3:A6')->getFill()->setFillType('solid')->getStartColor()->setRGB('EAF3FF');
        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(95);
    }

    private function styleTitle($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2559']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);
    }

    private function styleMeta($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EAF3FF']],
            'font' => ['color' => ['rgb' => '24466B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A2:A3')->getFont()->setBold(true);
        $sheet->getStyle('D2:D3')->getFont()->setBold(true);
        $sheet->getRowDimension(2)->setRowHeight(23);
        $sheet->getRowDimension(3)->setRowHeight(23);
    }

    private function styleHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(27);
    }

    private function statusConditionalFormatting($sheet, string $range): void
    {
        $conditions = [];
        foreach ([
            'Hadir' => ['DDF5EB', '08745C'],
            'Izin' => ['E4EFFF', '185AB4'],
            'Sakit' => ['FFF1D9', '975A08'],
            'Alpa' => ['FDE5E5', 'B42318'],
        ] as $label => [$background, $foreground]) {
            $condition = new Conditional();
            $condition->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$label.'"');
            $condition->getStyle()->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $foreground]],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $background]],
            ]);
            $conditions[] = $condition;
        }
        $sheet->getStyle($range)->setConditionalStyles($conditions);
    }
}
