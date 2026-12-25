<?php

namespace App\Http\Controllers;

use App\Models\PointTransaction;
use App\Models\User;
use App\Services\LearningPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentLeaderboardController extends Controller
{
    public function __construct(private LearningPointService $points) {}

    public function index(): View|RedirectResponse
    {
        $siswaId = session('siswa_id');
        $siswa = $siswaId ? User::with('kelas.paket')->where('id', $siswaId)->where('role', 'siswa')->first() : null;
        if (! $siswa) {
            return to_route('student.login');
        }

        $siswa = $siswa->withStudentClassContext();
        $kelasId = $siswa->kelas_id ? (int) $siswa->kelas_id : null;
        $board = $kelasId ? $this->points->leaderboard($kelasId) : collect();
        $top = $board->take(20);
        $me = $board->firstWhere('user_id', (int) $siswa->id);
        $history = PointTransaction::query()
            ->where('user_id', $siswa->id)
            ->latest('occurred_at')
            ->latest('id')
            ->limit(25)
            ->get();

        return view('siswa.leaderboard', [
            'siswa' => $siswa,
            'board' => $top,
            'me' => $me,
            'totalStudents' => $board->count(),
            'history' => $history,
        ]);
    }
}
