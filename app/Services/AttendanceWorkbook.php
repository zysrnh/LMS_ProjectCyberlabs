<?php

namespace App\Services;

use App\Models\Attendance;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceWorkbook
{
    public function download(Collection $people, Collection $records, string $date, string $tab, ?int $classId): StreamedResponse
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Absensi');
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', 'CSBI  |  ABSENSI '.mb_strtoupper($tab));
        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('D1', 'Lihat sheet Contoh');
        $sheet->getStyle('D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '185AB4']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EAF3FF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getColumnDimension('D')->setWidth(24);
        $sheet->setCellValue('A2', 'Tanggal');
        $sheet->setCellValueExplicit('B2', $date, DataType::TYPE_STRING);
        $sheet->setCellValue('A3', 'Jenis / ID kelas');
        $sheet->setCellValueExplicit('B3', $tab, DataType::TYPE_STRING);
        $sheet->setCellValue('C3', $classId ?? '');
        $sheet->fromArray(['ID Pengguna', 'Nama', 'Status'], null, 'A4');
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2559']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(38);
        $sheet->getStyle('A2:C3')->applyFromArray([
            'font' => ['color' => ['rgb' => '24466B']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EAF3FF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A2:A3')->getFont()->setBold(true);
        $sheet->getRowDimension(2)->setRowHeight(23);
        $sheet->getRowDimension(3)->setRowHeight(23);
        $sheet->getStyle('A4:C4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(27);
        foreach (['A' => 20, 'B' => 36, 'C' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $row = 5;
        foreach ($people as $person) {
            $sheet->setCellValue('A'.$row, $person->id);
            $sheet->setCellValueExplicit('B'.$row, $person->name, DataType::TYPE_STRING);
            $status = $records->get($person->id)?->status;
            $sheet->setCellValueExplicit('C'.$row, Attendance::STATUSES[$status] ?? '', DataType::TYPE_STRING);
            $sheet->getStyle('A'.$row.':C'.$row)->applyFromArray([
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $row % 2 === 0 ? 'F0F5FC' : 'FFFFFF']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE6F2']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('C'.$row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '185AB4']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E4EFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $validation = $sheet->getCell('C'.$row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setAllowBlank(true);
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Status tidak valid');
            $validation->setError('Pilih status dari daftar.');
            $validation->setFormula1('"'.implode(',', array_values(Attendance::STATUSES)).'"');
            $row++;
        }
        $sheet->freezePane('A5');
        $sheet->setAutoFilter('A4:C'.max(4, $row - 1));
        if ($row > 5) {
            $conditions = [];
            foreach ([
                'Hadir' => ['DDF5EB', '08745C'],
                'Izin' => ['E4EFFF', '185AB4'],
                'Sakit' => ['FFF1D9', '975A08'],
                'Alpa' => ['FDE5E5', 'B42318'],
            ] as $label => [$background, $foreground]) {
                $condition = new Conditional();
                $condition->setConditionType(Conditional::CONDITION_CELLIS)
                    ->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$label.'"');
                $condition->getStyle()->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => $foreground]],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $background]],
                ]);
                $conditions[] = $condition;
            }
            $sheet->getStyle('C5:C'.($row - 1))->setConditionalStyles($conditions);
        }
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $guide = $book->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->setShowGridlines(false);
        $guide->setCellValue('A1', 'CSBI  |  PETUNJUK ABSENSI');
        $guide->mergeCells('A1:B1');
        $guide->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2559']],
        ]);
        $guide->getRowDimension(1)->setRowHeight(34);
        foreach ([
            ['1', 'Buka sheet Absensi dan periksa tanggal serta jenis absensi.'],
            ['2', 'Lihat sheet Contoh untuk contoh pengisian. Pilih status pada kolom Status di sheet Absensi.'],
            ['3', 'Biarkan kosong jika belum ingin mencatat. Jangan ubah ID atau informasi tanggal.'],
            ['4', 'Simpan sebagai XLSX lalu impor ke tanggal dan kelas yang sama di LMS.'],
        ] as $index => [$number, $instruction]) {
            $guide->setCellValue('A'.($index + 3), $number);
            $guide->setCellValue('B'.($index + 3), $instruction);
            $guide->getRowDimension($index + 3)->setRowHeight(26);
        }
        $guide->getStyle('A3:A6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1860C3']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EAF3FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $guide->getColumnDimension('A')->setWidth(8);
        $guide->getColumnDimension('B')->setWidth(90);
        $example = $book->createSheet(1);
        $example->setTitle('Contoh');
        $example->setShowGridlines(false);
        $example->setCellValue('A1', 'CSBI  |  CONTOH PENGISIAN ABSENSI');
        $example->mergeCells('A1:C1');
        $example->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2559']],
        ]);
        $example->getRowDimension(1)->setRowHeight(38);
        $example->setCellValue('A2', 'Data contoh saja. Isi status pada sheet Absensi.');
        $example->mergeCells('A2:C2');
        $example->getRowDimension(2)->setRowHeight(24);
        $example->fromArray(['ID Pengguna', 'Nama', 'Status'], null, 'A4');
        $example->getStyle('A4:C4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
        ]);
        $example->getRowDimension(4)->setRowHeight(27);
        foreach ([
            ['CONTOH-01', 'Andi Pratama', 'Hadir', 'DDF5EB', '08745C'],
            ['CONTOH-02', 'Nadia Putri', 'Izin', 'E4EFFF', '185AB4'],
            ['CONTOH-03', 'Raka Saputra', 'Sakit', 'FFF1D9', '975A08'],
            ['CONTOH-04', 'Siti Aulia', 'Alpa', 'FDE5E5', 'B42318'],
        ] as $index => [$id, $name, $status, $background, $foreground]) {
            $number = $index + 5;
            $example->fromArray([$id, $name, $status], null, 'A'.$number);
            $example->getStyle('A'.$number.':C'.$number)->applyFromArray([
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $number % 2 === 0 ? 'F0F5FC' : 'FFFFFF']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE6F2']]],
            ]);
            $example->getStyle('C'.$number)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $foreground]],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $background]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $example->getRowDimension($number)->setRowHeight(24);
        }
        foreach (['A' => 20, 'B' => 36, 'C' => 20] as $column => $width) {
            $example->getColumnDimension($column)->setWidth($width);
        }
        $example->freezePane('A5');
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'template-absensi-'.$tab.'-'.$date.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function read(string $path, string $date, string $tab, ?int $classId): array
    {
        try {
            $reader = new XlsxReader();
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Absensi']);
            $book = $reader->load($path);
            $sheet = $book->getSheetByName('Absensi');
            if (! $sheet || $sheet->getHighestDataRow() > 5004
                || $sheet->rangeToArray('A4:C4', null, false, false)[0] !== ['ID Pengguna', 'Nama', 'Status']
                || $sheet->getCell('B2')->getValue() !== $date || $sheet->getCell('B3')->getValue() !== $tab
                || (string) $sheet->getCell('C3')->getValue() !== (string) ($classId ?? '')) {
                throw new \RuntimeException('Template tidak sesuai.');
            }
            $records = [];
            for ($row = 5; $row <= $sheet->getHighestDataRow(); $row++) {
                $id = $sheet->getCell('A'.$row)->getValue();
                $status = $sheet->getCell('C'.$row)->getValue();
                if ($status === null || $status === '') {
                    continue;
                }
                $status = is_string($status) ? mb_strtolower(trim($status)) : $status;
                if (! ctype_digit((string) $id) || ! is_string($status)
                    || ! array_key_exists($status, Attendance::STATUSES) || isset($records[$id])) {
                    throw ValidationException::withMessages(['file' => 'ID atau status tidak valid pada baris '.$row.'.']);
                }
                $records[$id] = $status;
            }
            $book->disconnectWorksheets();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Gunakan template absensi untuk tanggal, jenis, dan kelas yang dipilih.']);
        }
        if ($records === []) {
            throw ValidationException::withMessages(['file' => 'Belum ada status untuk diimpor.']);
        }

        return $records;
    }
}
