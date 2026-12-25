<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\PointTransaction;
use App\Services\LearningPointService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(private AdminData $data, private LearningPointService $points) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $classes = $this->data->classes()->with('paket')->orderBy('paket_id')->orderBy('nama')->get();
        $pakets = Paket::query()->whereIn('id', $classes->pluck('paket_id')->unique())->orderBy('id')->get();

        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;

        if ($kelasId !== null && ! $classes->contains('id', $kelasId)) {
            abort(403);
        }

        if ($kelasId === null && $paketId === null && $classes->isNotEmpty()) {
            $kelasId = (int) $classes->first()->id;
        }

        $board = collect();
        if ($kelasId !== null) {
            $board = $this->points->leaderboard($kelasId);
        } elseif ($paketId !== null) {
            $allowedClassIds = $classes->where('paket_id', $paketId)->pluck('id');
            $board = $this->points->leaderboard(null, $paketId)
                ->filter(fn (array $row) => $allowedClassIds->contains($row['kelas_id']))
                ->values()
                ->map(function (array $row, int $i): array {
                    $row['rank'] = $i + 1;

                    return $row;
                });
        }

        $userIds = $board->pluck('user_id');
        $history = $userIds->isNotEmpty()
            ? PointTransaction::query()
                ->with('user:id,name')
                ->whereIn('user_id', $userIds)
                ->latest('occurred_at')
                ->latest('id')
                ->limit(30)
                ->get()
            : collect();

        return view('admin.leaderboard.index', [
            'actor' => $actor,
            'classes' => $classes,
            'pakets' => $pakets,
            'selectedPaketId' => $paketId,
            'selectedKelasId' => $kelasId,
            'board' => $board,
            'history' => $history,
        ]);
    }
}
