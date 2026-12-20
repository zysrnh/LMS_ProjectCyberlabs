<?php

namespace App\Services;

use App\Models\AcademicSchedule;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicScheduleService
{
    public function validateRow(array $row, string $label): array
    {
        $validator = Validator::make($row, [
            'kelas_id' => ['required', 'integer', Rule::exists(Kelas::class, 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists(MataPelajaran::class, 'id')],
            'teacher_id' => ['required', 'integer', Rule::exists(User::class, 'id')->where('role', 'guru')],
            'day' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages(['jadwal' => $label.' · '.$validator->errors()->first()]);
        }

        return $validator->validated();
    }

    public function save(array $rows, ?AcademicSchedule $editing = null, bool $replace = false): void
    {
        DB::transaction(function () use ($rows, $editing, $replace): void {
            Kelas::orderBy('id')->lockForUpdate()->get(['id']);
            User::where('role', 'guru')->orderBy('id')->lockForUpdate()->get(['id']);
            $existing = AcademicSchedule::query()->get()->keyBy('id');
            if ($editing) {
                $existing->forget($editing->id);
            }
            $pending = [];
            foreach ($rows as $index => $row) {
                $key = $this->key($row);
                if (isset($pending[$key])) {
                    throw ValidationException::withMessages(['jadwal' => 'Baris jadwal duplikat pada kelas, hari, dan jam mulai yang sama.']);
                }
                $pending[$key] = $row;
            }
            $combined = [];
            foreach ($existing as $schedule) {
                $combined[$this->key($schedule->toArray())] = $schedule->toArray();
            }
            foreach ($pending as $key => $row) {
                if (isset($combined[$key]) && ! $replace) {
                    throw ValidationException::withMessages(['jadwal' => 'Jadwal kelas pada hari dan jam tersebut sudah ada.']);
                }
                $combined[$key] = $row;
            }
            $byDay = [];
            foreach ($combined as $row) {
                $start = substr($row['starts_at'], 0, 5);
                $end = substr($row['ends_at'], 0, 5);
                foreach ($byDay[$row['day']] ?? [] as $other) {
                    if (($row['kelas_id'] == $other['kelas_id'] || $row['teacher_id'] == $other['teacher_id'])
                        && $start < $other['end'] && $end > $other['start']) {
                        throw ValidationException::withMessages(['jadwal' => 'Bentrok jadwal pada '.AcademicSchedule::DAYS[$row['day']].' jam '.$start.'–'.$end.'. Periksa kelas dan guru.']);
                    }
                }
                $byDay[$row['day']][] = ['kelas_id' => $row['kelas_id'], 'teacher_id' => $row['teacher_id'], 'start' => $start, 'end' => $end];
            }
            foreach ($pending as $row) {
                if ($editing) {
                    $editing->update($row);
                } else {
                    AcademicSchedule::updateOrCreate(
                        ['kelas_id' => $row['kelas_id'], 'day' => $row['day'], 'starts_at' => $row['starts_at']],
                        $row
                    );
                }
            }
        });
    }

    private function key(array $row): string
    {
        return $row['kelas_id'].'-'.$row['day'].'-'.substr($row['starts_at'], 0, 5);
    }
}
