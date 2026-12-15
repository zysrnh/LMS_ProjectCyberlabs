<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\Paket;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'paket' => Paket::count(),
            'kelas' => Kelas::count(),
            'ujian' => Ujian::count(),
            'soal' => Soal::count(),
            'siswa' => User::where('role', 'siswa')->count(),
            'menunggu_penilaian' => Attempt::where('status', 'menunggu_penilaian')->count(),
            'selesai' => Attempt::where('status', 'selesai')->count(),
        ];

        $perluPenilaian = Attempt::query()
            ->with(['user', 'ujian.paket', 'ujian.kelas', 'ujian.mataPelajaran'])
            ->where('status', 'menunggu_penilaian')
            ->orderByDesc('submitted_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'perluPenilaian' => $perluPenilaian,
        ]);
    }
}
