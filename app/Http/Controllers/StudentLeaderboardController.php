<?php

namespace App\Http\Controllers;

use App\Models\PointTransaction;
use App\Models\User;
use App\Services\LearningPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentLeaderboardController extends Controller
{
    public function __construct(private LearningPointService $points) {}

    public function index(Request $request): View|RedirectResponse
    {
        $siswaId = session('siswa_id');
        $siswa = $siswaId ? User::with('kelas.paket')->where('id', $siswaId)->where('role', 'siswa')->first() : null;
        if (! $siswa) {
            return redirect()->guest(route('student.login'));
        }

        $siswa = $siswa->withStudentClassContext();
        $kelasId = $siswa->kelas_id ? (int) $siswa->kelas_id : null;
        $tab = $request->query('tab') === 'streak' ? 'streak' : 'points';

        $pointsBoard = $kelasId ? $this->points->leaderboard($kelasId, null, null, 'points') : collect();
        $streakBoard = $kelasId ? $this->points->leaderboard($kelasId, null, null, 'streak') : collect();

        $topPoints = $pointsBoard->take(15);
        $topStreak = $streakBoard->take(15);

        $mePoints = $pointsBoard->firstWhere('user_id', (int) $siswa->id);
        $meStreak = $streakBoard->firstWhere('user_id', (int) $siswa->id);

        $history = PointTransaction::query()
            ->where('user_id', $siswa->id)
            ->orderByRaw('COALESCE(revoked_at, occurred_at) DESC')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'history_page')
            ->withQueryString();

        return view('siswa.leaderboard', [
            'siswa' => $siswa,
            'tab' => $tab,
            'topPoints' => $topPoints,
            'topStreak' => $topStreak,
            'mePoints' => $mePoints,
            'meStreak' => $meStreak,
            'totalStudents' => $pointsBoard->count(),
            'history' => $history,
        ]);
    }
}
