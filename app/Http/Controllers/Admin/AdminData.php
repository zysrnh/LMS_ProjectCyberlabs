<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Kelas;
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
