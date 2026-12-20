<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\Paket;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminData
{
    public function __construct(private Request $request) {}

    public function packages(): Builder
    {
        return $this->restrict(Paket::query(), 'paket.id');
    }

    public function classes(): Builder
    {
        return $this->restrict(Kelas::query(), 'kelas.paket_id');
    }

    public function exams(): Builder
    {
        return $this->restrict(Ujian::query(), 'ujian.paket_id');
    }

    public function attempts(): Builder
    {
        return Attempt::query()->when($this->request->user()->isGuru(),
            fn (Builder $query) => $query->whereIn('attempt.ujian_id', $this->exams()->select('id')));
    }

    public function students(): Builder
    {
        return User::where('users.role', 'siswa')->when($this->request->user()->isGuru(),
            fn (Builder $query) => $query->whereIn('users.kelas_id', $this->classes()->select('id')));
    }

    public function materialReport(LearningMaterial $lesson): array
    {
        $class = $this->students()->where('kelas_id', $lesson->kelas_id);
        $students = (clone $class)->with('registration:student_id,profile')
            ->orderBy('name')->orderBy('id')->paginate(8, ['id', 'name'], 'pembaca')->withQueryString();
        $entries = $lesson->progress()->whereIn('user_id', $class->select('id'));
        $opened = (clone $entries)->count();
        $completed = (clone $entries)->whereNotNull('completed_at')->get(['created_at', 'completed_at']);
        $finished = $completed->count();
        $average = $completed->avg(fn ($record) => $record->elapsedSeconds());
        $records = $entries->whereIn('user_id', $students->pluck('id'))->with('visits')->get()->keyBy('user_id');

        return compact('students', 'records', 'opened', 'finished', 'lesson', 'average');
    }

    public function teachers(): Builder
    {
        return User::where('role', 'guru')->when($this->request->user()->isGuru(),
            fn (Builder $query) => $query->whereHas('paketAjar', fn (Builder $packages) => $this->restrict($packages, 'paket.id')));
    }

    private function restrict(Builder $query, string $column): Builder
    {
        $user = $this->request->user();
        if ($user->isGuru()) {
            $query->whereIn($column, $user->paketAjar->modelKeys());
        }

        return $query;
    }
}
