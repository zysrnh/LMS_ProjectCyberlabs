<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\PointTransaction;
use App\Services\LearningPointService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(private AdminData $data, private LearningPointService $points) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $classes = $this->data->classes()->with('paket')->orderBy('paket_id')->orderBy('nama')->get();
        $allowedClassIds = $classes->pluck('id')->map(fn ($id) => (int) $id);
        $pakets = Paket::query()
            ->whereIn('id', $classes->pluck('paket_id')->unique())
            ->orderBy('id')
            ->get();

        $paketId = $request->integer('paket_id') ?: null;
        $kelasId = $request->integer('kelas_id') ?: null;
        $range = in_array($request->integer('range'), [7, 30], true) ? $request->integer('range') : 7;
        $tab = $request->query('tab') === 'streak' ? 'streak' : 'points';

        if ($paketId !== null && ! $pakets->contains('id', $paketId)) {
            abort(403);
        }

        if ($kelasId !== null && ! $classes->contains('id', $kelasId)) {
            abort(403);
        }

        if ($kelasId !== null && $paketId !== null) {
            $selectedClass = $classes->firstWhere('id', $kelasId);
            if ($selectedClass && (int) $selectedClass->paket_id !== $paketId) {
                $kelasId = null;
            }
        }

        $pointsBoard = $this->points->leaderboard($kelasId, $paketId, $allowedClassIds, 'points');
        $streakBoard = $this->points->leaderboard($kelasId, $paketId, $allowedClassIds, 'streak');

        $analytics = $this->points->analytics($pointsBoard);

        $pointsPaginator = $this->paginateCollection($pointsBoard, 10, 'points_page', $request);
        $streakPaginator = $this->paginateCollection($streakBoard, 10, 'streak_page', $request);

        $userIds = $pointsBoard->pluck('user_id');
        $history = $userIds->isNotEmpty()
            ? PointTransaction::query()
                ->with(['user:id,name,kelas_id', 'user.kelas:id,nama'])
                ->whereIn('user_id', $userIds)
                ->orderByRaw('COALESCE(revoked_at, occurred_at) DESC')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'history_page')
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 10, 1, [
                'path' => $request->url(),
                'pageName' => 'history_page',
            ]);

        $paketOptions = array_merge(
            [['value' => '', 'label' => __('ui.all_packages')]],
            $pakets->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nama])->all()
        );

        $classesForJs = $classes->map(fn ($c) => [
            'value' => (string) $c->id,
            'label' => ($c->paket?->nama ? $c->paket->nama.' · ' : '').$c->nama,
            'paket_id' => (string) $c->paket_id,
        ])->values()->all();

        return view('admin.leaderboard.index', [
            'actor' => $actor,
            'paketOptions' => $paketOptions,
            'classesForJs' => $classesForJs,
            'selectedPaketId' => $paketId ? (string) $paketId : '',
            'selectedKelasId' => $kelasId ? (string) $kelasId : '',
            'range' => $range,
            'tab' => $tab,
            'summary' => $analytics['summary'],
            'daily7' => $analytics['daily_7'],
            'daily30' => $analytics['daily_30'],
            'topStudents' => $analytics['top_students'],
            'pointsBoard' => $pointsPaginator,
            'streakBoard' => $streakPaginator,
            'history' => $history,
        ]);
    }

    private function paginateCollection(Collection $items, int $perPage, string $pageName, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query($pageName, 1));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return (new LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'pageName' => $pageName]
        ))->withQueryString();
    }
}
