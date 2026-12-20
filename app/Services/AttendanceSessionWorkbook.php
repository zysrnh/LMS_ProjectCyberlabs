<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceSessionWorkbook
{
    private const HEADERS = ['Tanggal (YYYY-MM-DD)', 'ID Kelas', 'Mulai (HH:MM)', 'Selesai (HH:MM)', 'ID Mapel', 'ID Guru'];

    public function download(iterable $classes, iterable $subjects, iterable $teachers): StreamedResponse
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Jadwal');
        $sheet->setShowGridlines(false);
        $sheet->setCellValue('A1', 'CSBI | JADWAL SESI ABSENSI');
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A2', 'Satu baris untuk satu sesi pada tanggal tertentu. Isi mulai baris 5.');
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A3', 'Gunakan ID dari sheet Referensi. Jam menggunakan WIB.');
        $sheet->mergeCells('A3:F3');
        $sheet->fromArray(self::HEADERS, null, 'A4');
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1B2559']],
        ]);
        $sheet->getStyle('A4:F4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->getRowDimension(4)->setRowHeight(26);
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setWidth(23);
        }
        $sheet->getStyle('A5:A2004')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->freezePane('A5');
        $reference = $book->createSheet();
        $reference->setTitle('Referensi');
        $reference->fromArray(['ID Kelas', 'Paket / Kelas', 'ID Mapel', 'Mapel', 'ID Guru', 'Guru'], null, 'A1');
        $reference->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
        ]);
        $row = 2;
        foreach ($classes as $class) {
            $reference->setCellValue('A'.$row, $class->id);
            $reference->setCellValueExplicit('B'.$row++, $class->paket->nama.' / '.$class->nama, DataType::TYPE_STRING);
        }
        $row = 2;
        foreach ($subjects as $subject) {
            $reference->setCellValue('C'.$row, $subject->id);
            $reference->setCellValueExplicit('D'.$row++, $subject->nama, DataType::TYPE_STRING);
        }
        $row = 2;
        foreach ($teachers as $teacher) {
            $reference->setCellValue('E'.$row, $teacher->id);
            $reference->setCellValueExplicit('F'.$row++, $teacher->name, DataType::TYPE_STRING);
        }
        foreach (range('A', 'F') as $column) {
            $reference->getColumnDimension($column)->setWidth(in_array($column, ['B', 'D', 'F'], true) ? 32 : 16);
        }
        $example = $book->createSheet();
        $example->setTitle('Contoh');
        $example->fromArray(self::HEADERS, null, 'A1');
        $example->fromArray(['2026-12-21', 1, '07:30', '08:30', 1, 1], null, 'A2');
        $example->setCellValue('A4', 'Contoh ilustrasi. Sesuaikan ID dengan sheet Referensi pada sheet Jadwal.');
        $example->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1860C3']],
        ]);
        foreach (range('A', 'F') as $column) {
            $example->getColumnDimension($column)->setWidth(23);
        }
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'template-jadwal-sesi-absensi-csbi.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(string $path): int
    {
        try {
            $reader = new XlsxReader();
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Jadwal']);
            $book = $reader->load($path);
            $sheet = $book->getSheetByName('Jadwal');
            if (! $sheet || $sheet->getHighestDataRow() > 2004
                || $sheet->rangeToArray('A4:F4', null, false, false)[0] !== self::HEADERS) {
                throw new \RuntimeException('Template tidak sesuai.');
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
                $date = is_numeric($values[0]) ? Date::excelToDateTimeObject((float) $values[0])->format('Y-m-d') : trim((string) $values[0]);
                $row = [
                    'scheduled_on' => $date, 'kelas_id' => $values[1],
                    'starts_at' => $this->time($values[2]), 'ends_at' => $this->time($values[3]),
                    'mata_pelajaran_id' => $values[4], 'teacher_id' => $values[5],
                ];
                $validator = Validator::make($row, [
                    'scheduled_on' => ['required', 'date_format:Y-m-d'],
                    'kelas_id' => ['required', 'integer', Rule::exists(Kelas::class, 'id')],
                    'mata_pelajaran_id' => ['required', 'integer', Rule::exists(MataPelajaran::class, 'id')],
                    'teacher_id' => ['required', 'integer', Rule::exists(User::class, 'id')->where('role', 'guru')],
                    'starts_at' => ['required', 'date_format:H:i'],
                    'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
                ]);
                if ($validator->fails()) {
                    throw ValidationException::withMessages(['file' => 'Baris '.$number.' · '.$validator->errors()->first()]);
                }
                $key = $row['kelas_id'].'-'.$date.'-'.$row['starts_at'];
                if (isset($rows[$key])) {
                    throw ValidationException::withMessages(['file' => 'Jadwal duplikat pada baris '.$number.'.']);
                }
                $rows[$key] = $row;
            }
            $book->disconnectWorksheets();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Gunakan template jadwal sesi absensi CSBI yang sesuai.']);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Belum ada jadwal untuk diimpor.']);
        }

        DB::transaction(function () use ($rows): void {
            Kelas::orderBy('id')->lockForUpdate()->get(['id']);
            User::where('role', 'guru')->orderBy('id')->lockForUpdate()->get(['id']);
            $dates = array_unique(array_column($rows, 'scheduled_on'));
            $existing = AttendanceSession::whereIn('scheduled_on', $dates)->get();
            $combined = [];
            foreach ($existing as $session) {
                $key = $session->kelas_id.'-'.$session->scheduled_on->toDateString().'-'.substr($session->starts_at, 0, 5);
                $combined[$key] = $session->toArray();
            }
            $combined = array_replace($combined, $rows);
            $byDate = [];
            foreach ($combined as $row) {
                $start = substr($row['starts_at'], 0, 5);
                $end = substr($row['ends_at'], 0, 5);
                foreach ($byDate[$row['scheduled_on']] ?? [] as $other) {
                    if (($row['kelas_id'] == $other['kelas_id'] || $row['teacher_id'] == $other['teacher_id'])
                        && $start < $other['end'] && $end > $other['start']) {
                        throw ValidationException::withMessages(['file' => 'Jadwal bentrok pada '.$row['scheduled_on'].' pukul '.$start.'.']);
                    }
                }
                $byDate[$row['scheduled_on']][] = ['kelas_id' => $row['kelas_id'], 'teacher_id' => $row['teacher_id'], 'start' => $start, 'end' => $end];
            }
            foreach ($rows as $row) {
                AttendanceSession::updateOrCreate([
                    'kelas_id' => $row['kelas_id'], 'scheduled_on' => $row['scheduled_on'], 'starts_at' => $row['starts_at'],
                ], $row);
            }
        });

        return count($rows);
    }

    private function time(mixed $value): string
    {
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $minutes = (int) round((float) $value * 1440);

            return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return substr(trim((string) $value), 0, 5);
    }
}
