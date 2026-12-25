<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\PointTransaction;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LearningPointService
{
    private const TZ = 'Asia/Jakarta';

    /**
     * Award points idempotently for a completed learning activity.
     * Restores a previously revoked transaction for the same source without duplication.
     */
    public function award(
        int $userId,
        string $activityType,
        string $sourceType,
        int $sourceId,
        string $reason,
        ?CarbonInterface $occurredAt = null
    ): ?PointTransaction {
        $points = PointTransaction::POINTS[$activityType] ?? null;
        if ($points === null || $points <= 0) {
            return null;
        }

        $timestamp = ($occurredAt ?? now())->copy()->timezone(config('app.timezone'));

        return DB::transaction(function () use ($userId, $activityType, $sourceType, $sourceId, $points, $reason, $timestamp): ?PointTransaction {
            $existing = PointTransaction::query()
                ->where('user_id', $userId)
                ->where('activity_type', $activityType)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->isRevoked()) {
                    $existing->update([
                        'points' => $points,
                        'reason' => $reason,
                        'revoked_at' => null,
                        'revoked_reason' => null,
                    ]);
                }

                return $existing;
            }

            try {
                return PointTransaction::create([
                    'user_id' => $userId,
                    'activity_type' => $activityType,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'points' => $points,
                    'reason' => $reason,
                    'occurred_at' => $timestamp,
                ]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                    $row = PointTransaction::query()
                        ->where('user_id', $userId)
                        ->where('activity_type', $activityType)
                        ->where('source_type', $sourceType)
                        ->where('source_id', $sourceId)
                        ->first();

                    if ($row && $row->isRevoked()) {
                        $row->update([
                            'points' => $points,
                            'reason' => $reason,
                            'revoked_at' => null,
                            'revoked_reason' => null,
                        ]);
                    }

                    return $row;
                }

                throw $e;
            }
        });
    }

    /**
     * Revoke points for a given activity source while preserving ledger audit trail.
     */
    public function revoke(
        int $userId,
        string $activityType,
        string $sourceType,
        int $sourceId,
        string $reason = 'Poin dicabut karena perubahan status'
    ): int {
        return PointTransaction::query()
            ->active()
            ->where('user_id', $userId)
            ->where('activity_type', $activityType)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->update([
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]);
    }

    public function awardMaterialRead(int $userId, LearningMaterial $material, ?CarbonInterface $occurredAt = null): ?PointTransaction
    {
        return $this->award(
            $userId,
            PointTransaction::TYPE_MATERIAL_READ,
            LearningMaterial::class,
            (int) $material->id,
            'Materi selesai dibaca: '.$material->title,
            $occurredAt
        );
    }

    public function awardAssignmentSubmitted(int $userId, LearningMaterial $material, ?CarbonInterface $occurredAt = null): ?PointTransaction
    {
        return $this->award(
            $userId,
            PointTransaction::TYPE_ASSIGNMENT_SUBMITTED,
            LearningMaterial::class,
            (int) $material->id,
            'Tugas dikumpulkan: '.$material->title,
            $occurredAt
        );
    }

    public function awardMaterialQuizCompleted(int $userId, LearningMaterial $material, ?CarbonInterface $occurredAt = null): ?PointTransaction
    {
        return $this->award(
            $userId,
            PointTransaction::TYPE_MATERIAL_QUIZ_COMPLETED,
            LearningMaterial::class,
            (int) $material->id,
            'Kuis materi selesai: '.$material->title,
            $occurredAt
        );
    }

    public function awardExamCompleted(int $userId, Ujian $ujian, ?CarbonInterface $occurredAt = null): ?PointTransaction
    {
        $ujian->loadMissing('mataPelajaran');
        $title = $ujian->mataPelajaran?->nama ?? ('Ujian #'.$ujian->id);

        return $this->award(
            $userId,
            PointTransaction::TYPE_EXAM_COMPLETED,
            Ujian::class,
            (int) $ujian->id,
            'Ujian selesai: '.$title,
            $occurredAt
        );
    }

    public function syncAttendanceStatus(int $userId, AttendanceSession $session, ?string $status, ?CarbonInterface $occurredAt = null): void
    {
        if ($status === 'hadir') {
            $this->award(
                $userId,
                PointTransaction::TYPE_ATTENDANCE_PRESENT,
                AttendanceSession::class,
                (int) $session->id,
                'Absensi Hadir: '.$session->scheduled_on->format('d/m/Y'),
                $occurredAt ?? $session->scheduled_on
            );

            return;
        }

        $statusLabel = match ($status) {
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpa' => 'Alpa',
            default => 'Dihapus',
        };

        $this->revoke(
            $userId,
            PointTransaction::TYPE_ATTENDANCE_PRESENT,
            AttendanceSession::class,
            (int) $session->id,
            'Absensi diubah menjadi '.$statusLabel.' ('.$session->scheduled_on->format('d/m/Y').')'
        );
    }

    public function syncDailyAttendanceStatus(int $userId, Attendance $record, ?string $status): void
    {
        $dateLabel = $record->attendance_date?->format('d/m/Y') ?? '-';
        if ($status === 'hadir') {
            $this->award(
                $userId,
                PointTransaction::TYPE_ATTENDANCE_PRESENT,
                Attendance::class,
                (int) $record->id,
                'Absensi Hadir: '.$dateLabel,
                $record->attendance_date
            );

            return;
        }

        $statusLabel = match ($status) {
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpa' => 'Alpa',
            default => 'Dihapus',
        };

        $this->revoke(
            $userId,
            PointTransaction::TYPE_ATTENDANCE_PRESENT,
            Attendance::class,
            (int) $record->id,
            'Absensi diubah menjadi '.$statusLabel.' ('.$dateLabel.')'
        );
    }

    public function totalPointsForUser(int $userId): int
    {
        return (int) PointTransaction::query()
            ->active()
            ->where('user_id', $userId)
            ->sum('points');
    }

    /**
     * Calculate active streak and best streak (in WIB calendar days) per user_id.
     *
     * @param  Collection<int, int>  $userIds
     * @return Collection<int, array{current_streak: int, best_streak: int}>
     */
    public function calculateStreaksForUsers(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $rows = PointTransaction::query()
            ->active()
            ->whereIn('user_id', $userIds)
            ->get(['user_id', 'occurred_at']);

        $today = Carbon::now(self::TZ)->startOfDay();
        $yesterday = $today->copy()->subDay();

        $datesByUser = [];
        foreach ($rows as $row) {
            if (! $row->occurred_at) {
                continue;
            }
            $dayKey = $row->occurred_at->copy()->timezone(self::TZ)->toDateString();
            $datesByUser[(int) $row->user_id][$dayKey] = true;
        }

        $result = collect();
        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            $keys = array_keys($datesByUser[$uid] ?? []);
            if (empty($keys)) {
                $result->put($uid, ['current_streak' => 0, 'best_streak' => 0]);

                continue;
            }

            sort($keys);
            $best = 1;
            $run = 1;
            $count = count($keys);

            for ($i = 1; $i < $count; $i++) {
                $prev = Carbon::createFromFormat('Y-m-d', $keys[$i - 1], self::TZ)->startOfDay();
                $curr = Carbon::createFromFormat('Y-m-d', $keys[$i], self::TZ)->startOfDay();
                if ($prev->copy()->addDay()->toDateString() === $curr->toDateString()) {
                    $run++;
                } else {
                    $run = 1;
                }
                if ($run > $best) {
                    $best = $run;
                }
            }

            $lastDay = Carbon::createFromFormat('Y-m-d', $keys[$count - 1], self::TZ)->startOfDay();
            $current = 0;
            if ($lastDay->equalTo($today) || $lastDay->equalTo($yesterday)) {
                $current = 1;
                for ($i = $count - 2; $i >= 0; $i--) {
                    $prev = Carbon::createFromFormat('Y-m-d', $keys[$i], self::TZ)->startOfDay();
                    $next = Carbon::createFromFormat('Y-m-d', $keys[$i + 1], self::TZ)->startOfDay();
                    if ($prev->copy()->addDay()->toDateString() === $next->toDateString()) {
                        $current++;
                    } else {
                        break;
                    }
                }
            }

            $result->put($uid, [
                'current_streak' => $current,
                'best_streak' => $best,
            ]);
        }

        return $result;
    }

    /**
     * Build ranked leaderboard rows for a given class, paket, or allowed classes.
     * Ordering (points): total_points DESC, last_activity_at DESC, user_id ASC.
     * Ordering (streak): current_streak DESC, best_streak DESC, total_points DESC, last_activity_at DESC, user_id ASC.
     *
     * @param  ?Collection<int, int>  $allowedClassIds
     * @return Collection<int, array{rank: int, user_id: int, name: string, kelas_id: ?int, kelas_name: string, paket_name: string, total_points: int, current_streak: int, best_streak: int, last_activity_at: ?string}>
     */
    public function leaderboard(
        ?int $kelasId = null,
        ?int $paketId = null,
        ?Collection $allowedClassIds = null,
        string $sortBy = 'points'
    ): Collection {
        $studentsQuery = User::query()
            ->with('kelas.paket')
            ->where('role', 'siswa')
            ->select(['users.id', 'users.name', 'users.kelas_id']);

        if ($allowedClassIds !== null) {
            if ($allowedClassIds->isEmpty()) {
                return collect();
            }
            $studentsQuery->whereIn('users.kelas_id', $allowedClassIds);
        }

        if ($kelasId !== null) {
            $studentsQuery->where('users.kelas_id', $kelasId);
        } elseif ($paketId !== null) {
            $kelasIds = Kelas::query()->where('paket_id', $paketId)->pluck('id');
            $studentsQuery->whereIn('users.kelas_id', $kelasIds);
        }

        $students = $studentsQuery->get();
        if ($students->isEmpty()) {
            return collect();
        }

        $userIds = $students->pluck('id')->map(fn ($id) => (int) $id);

        $aggregates = PointTransaction::query()
            ->active()
            ->selectRaw('user_id, COALESCE(SUM(points), 0) as total_points, MAX(occurred_at) as last_activity_at')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $streaks = $this->calculateStreaksForUsers($userIds);

        $mapped = $students->map(function (User $student) use ($aggregates, $streaks): array {
            $uid = (int) $student->id;
            $agg = $aggregates->get($uid);
            $streak = $streaks->get($uid, ['current_streak' => 0, 'best_streak' => 0]);

            return [
                'user_id' => $uid,
                'name' => $student->name,
                'kelas_id' => $student->kelas_id ? (int) $student->kelas_id : null,
                'kelas_name' => $student->kelas?->nama ?? '-',
                'paket_name' => $student->kelas?->paket?->nama ?? '-',
                'total_points' => $agg ? (int) $agg->total_points : 0,
                'current_streak' => (int) $streak['current_streak'],
                'best_streak' => (int) $streak['best_streak'],
                'last_activity_at' => $agg?->last_activity_at,
            ];
        });

        $sorted = $mapped->sort(function (array $a, array $b) use ($sortBy): int {
            if ($sortBy === 'streak') {
                if ($a['current_streak'] !== $b['current_streak']) {
                    return $b['current_streak'] <=> $a['current_streak'];
                }
                if ($a['best_streak'] !== $b['best_streak']) {
                    return $b['best_streak'] <=> $a['best_streak'];
                }
            }

            if ($a['total_points'] !== $b['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }

            $aTime = $a['last_activity_at'] ? strtotime((string) $a['last_activity_at']) : 0;
            $bTime = $b['last_activity_at'] ? strtotime((string) $b['last_activity_at']) : 0;
            if ($aTime !== $bTime) {
                return $bTime <=> $aTime;
            }

            return $a['user_id'] <=> $b['user_id'];
        })->values();

        return $sorted->map(function (array $row, int $index): array {
            $row['rank'] = $index + 1;

            return $row;
        });
    }

    /**
     * Build summary stats and chart datasets (7-day & 30-day daily points, top 5 students)
     * strictly from real ledger transactions for the filtered student cohort.
     *
     * @param  Collection<int, array<string, mixed>>  $pointsBoard
     * @return array{
     *     summary: array{total_students: int, total_points: int, avg_points: float, highest_streak: int},
     *     daily_7: array<int, array{date: string, label: string, full_label: string, points: int, count: int}>,
     *     daily_30: array<int, array{date: string, label: string, full_label: string, points: int, count: int}>,
     *     top_students: array<int, array{rank: int, user_id: int, name: string, kelas_name: string, total_points: int}>
     * }
     */
    public function analytics(Collection $pointsBoard): array
    {
        $totalStudents = $pointsBoard->count();
        $totalPoints = (int) $pointsBoard->sum('total_points');
        $avgPoints = $totalStudents > 0 ? round($totalPoints / $totalStudents, 1) : 0.0;
        $highestStreak = (int) ($pointsBoard->max('current_streak') ?? 0);

        $userIds = $pointsBoard->pluck('user_id')->map(fn ($id) => (int) $id);

        $todayWib = Carbon::now(self::TZ)->startOfDay();
        $start30Utc = $todayWib->copy()->subDays(29)->utc();

        $txRows = $userIds->isNotEmpty()
            ? PointTransaction::query()
                ->active()
                ->whereIn('user_id', $userIds)
                ->where('occurred_at', '>=', $start30Utc)
                ->get(['points', 'occurred_at'])
            : collect();

        $byDate = [];
        foreach ($txRows as $tx) {
            if (! $tx->occurred_at) {
                continue;
            }
            $dateKey = $tx->occurred_at->copy()->timezone(self::TZ)->toDateString();
            if (! isset($byDate[$dateKey])) {
                $byDate[$dateKey] = ['points' => 0, 'count' => 0];
            }
            $byDate[$dateKey]['points'] += (int) $tx->points;
            $byDate[$dateKey]['count']++;
        }

        $buildSeries = function (int $days) use ($todayWib, $byDate): array {
            $series = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $day = $todayWib->copy()->subDays($i);
                $key = $day->toDateString();
                $series[] = [
                    'date' => $key,
                    'label' => $day->format('d/m'),
                    'full_label' => $day->translatedFormat('d M Y'),
                    'points' => $byDate[$key]['points'] ?? 0,
                    'count' => $byDate[$key]['count'] ?? 0,
                ];
            }

            return $series;
        };

        $topStudents = $pointsBoard
            ->filter(fn (array $row) => $row['total_points'] > 0)
            ->take(5)
            ->map(fn (array $row) => [
                'rank' => $row['rank'],
                'user_id' => $row['user_id'],
                'name' => $row['name'],
                'kelas_name' => $row['kelas_name'],
                'total_points' => $row['total_points'],
            ])
            ->values()
            ->all();

        return [
            'summary' => [
                'total_students' => $totalStudents,
                'total_points' => $totalPoints,
                'avg_points' => $avgPoints,
                'highest_streak' => $highestStreak,
            ],
            'daily_7' => $buildSeries(7),
            'daily_30' => $buildSeries(30),
            'top_students' => $topStudents,
        ];
    }

    /**
     * Get student's rank, streak, and total points within their class.
     *
     * @return array{rank: ?int, total_students: int, total_points: int, current_streak: int, best_streak: int}
     */
    public function studentSummary(User $student): array
    {
        if (! $student->kelas_id) {
            $streaks = $this->calculateStreaksForUsers(collect([(int) $student->id]))->get((int) $student->id, ['current_streak' => 0, 'best_streak' => 0]);

            return [
                'rank' => null,
                'total_students' => 0,
                'total_points' => $this->totalPointsForUser((int) $student->id),
                'current_streak' => (int) $streaks['current_streak'],
                'best_streak' => (int) $streaks['best_streak'],
            ];
        }

        $board = $this->leaderboard((int) $student->kelas_id);
        $entry = $board->firstWhere('user_id', (int) $student->id);

        return [
            'rank' => $entry['rank'] ?? null,
            'total_students' => $board->count(),
            'total_points' => $entry['total_points'] ?? 0,
            'current_streak' => $entry['current_streak'] ?? 0,
            'best_streak' => $entry['best_streak'] ?? 0,
        ];
    }
}
