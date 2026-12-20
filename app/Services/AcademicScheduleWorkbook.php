<?php

namespace App\Services;

use App\Models\AcademicSchedule;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AcademicScheduleWorkbook
{
    private const HEADERS = ['ID Kelas', 'Hari (1-7)', 'Mulai (HH:MM)', 'Selesai (HH:MM)', 'ID Mapel', 'ID Guru'];

    public function download(iterable $schedules, iterable $classes, iterable $subjects, iterable $teachers, bool $template): StreamedResponse
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Jadwal');
        $sheet->setCellValue('A1', $template ? 'TEMPLATE JADWAL CSBI' : 'JADWAL AKADEMIK CSBI');
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A2', 'Isi mulai baris 5. Gunakan ID pada sheet Referensi. Jam WIB, contoh 07:30.');
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A3', 'Impor memperbarui kelas, hari, dan jam mulai yang sama.');
        $sheet->mergeCells('A3:F3');
        $sheet->fromArray(self::HEADERS, null, 'A4');
        $row = 5;
        foreach ($schedules as $schedule) {
            $sheet->fromArray([
                $schedule->kelas_id, $schedule->day, substr($schedule->starts_at, 0, 5),
                substr($schedule->ends_at, 0, 5), $schedule->mata_pelajaran_id, $schedule->teacher_id,
            ], null, 'A'.$row++);
        }
        $this->styleSheet($sheet, 'F', 4);
        foreach (['A' => 15, 'B' => 17, 'C' => 21, 'D' => 21, 'E' => 15, 'F' => 15] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $reference = $book->createSheet();
        $reference->setTitle('Referensi');
        $reference->fromArray(['REFERENSI JADWAL CSBI'], null, 'A1');
        $reference->mergeCells('A1:H1');
        $reference->fromArray(['ID Kelas', 'Paket / Kelas', 'ID Mapel', 'Mata pelajaran', 'ID Guru', 'Nama guru', 'Kode hari', 'Hari'], null, 'A2');
        $row = 3;
        foreach ($classes as $class) {
            $reference->setCellValue('A'.$row, $class->id);
            $reference->setCellValueExplicit('B'.$row++, $class->paket->nama.' / '.$class->nama, DataType::TYPE_STRING);
        }
        $row = 3;
        foreach ($subjects as $subject) {
            $reference->setCellValue('C'.$row, $subject->id);
            $reference->setCellValueExplicit('D'.$row++, $subject->nama, DataType::TYPE_STRING);
        }
        $row = 3;
        foreach ($teachers as $teacher) {
            $reference->setCellValue('E'.$row, $teacher->id);
            $reference->setCellValueExplicit('F'.$row++, $teacher->name, DataType::TYPE_STRING);
        }
        $row = 3;
        foreach (AcademicSchedule::DAYS as $day => $name) {
            $reference->setCellValue('G'.$row, $day);
            $reference->setCellValue('H'.$row++, $name);
        }
        $this->styleSheet($reference, 'H', 2);
        foreach (range('A', 'H') as $column) {
            $reference->getColumnDimension($column)->setWidth(in_array($column, ['B', 'D', 'F'], true) ? 30 : 16);
        }
        $book->setActiveSheetIndex(0);
        $filename = $template ? 'template-jadwal-csbi.xlsx' : 'jadwal-csbi-'.now('Asia/Jakarta')->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function read(string $path, AcademicScheduleService $service): array
    {
        try {
            $reader = new XlsxReader();
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Jadwal']);
            $book = $reader->load($path);
            $sheet = $book->getSheetByName('Jadwal');
            if (! $sheet || $sheet->getHighestDataRow() > 2004) {
                throw new \RuntimeException('Sheet tidak sesuai.');
            }
            $headers = $sheet->rangeToArray('A4:F4', null, false, false)[0];
            if ($headers !== self::HEADERS) {
                throw new \RuntimeException('Header tidak sesuai.');
            }
            $rows = [];
            for ($number = 5; $number <= $sheet->getHighestDataRow(); $number++) {
                $values = $sheet->rangeToArray('A'.$number.':F'.$number, null, false, false)[0];
                if (count(array_filter($values, fn ($value): bool => $value !== null && $value !== '')) === 0) {
                    continue;
                }
                if (array_filter($values, fn ($value): bool => is_string($value) && str_starts_with($value, '='))) {
                    throw ValidationException::withMessages(['file' => 'Rumus tidak diperbolehkan pada baris '.$number.'.']);
                }
                $rows[] = $service->validateRow([
                    'kelas_id' => $values[0], 'day' => $values[1],
                    'starts_at' => $this->time($values[2]), 'ends_at' => $this->time($values[3]),
                    'mata_pelajaran_id' => $values[4], 'teacher_id' => $values[5],
                ], 'Baris '.$number);
            }
            $book->disconnectWorksheets();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'File tidak sesuai. Gunakan template XLSX jadwal CSBI, maksimal 2.000 baris.']);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Tidak ada baris jadwal untuk diimpor.']);
        }

        return $rows;
    }

    private function time(mixed $value): string
    {
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $minutes = (int) round((float) $value * 1440);

            return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }
        $value = trim((string) $value);

        return preg_match('/^(\d{2}:\d{2}):00$/', $value, $match) ? $match[1] : $value;
    }

    private function styleSheet(Worksheet $sheet, string $lastColumn, int $header): void
    {
        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '1B2559']],
        ]);
        $sheet->getStyle('A'.$header.':'.$lastColumn.$header)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($header)->setRowHeight(26);
        $sheet->freezePane('A'.($header + 1));
        $sheet->setAutoFilter('A'.$header.':'.$lastColumn.$header);
    }
}
