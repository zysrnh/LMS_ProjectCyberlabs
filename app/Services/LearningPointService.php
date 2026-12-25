<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\PointTransaction;
use App\Models\Ujian;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LearningPointService
{
    /**
     * Award points idempotently for a completed learning activity.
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

        return DB::transaction(function () use ($userId, $activityType, $sourceType, $sourceId, $points, $reason, $occurredAt): ?PointTransaction {
            try {
                return PointTransaction::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'activity_type' => $activityType,
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                    ],
                    [
                        'points' => $points,
                        'reason' => $reason,
                        'occurred_at' => $occurredAt ?? now(),
                    ]
                );
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                    return PointTransaction::query()
                        ->where('user_id', $userId)
                        ->where('activity_type', $activityType)
                        ->where('source_type', $sourceType)
                        ->where('source_id', $sourceId)
                        ->first();
                }

                throw $e;
            }
        });
    }

    /**
     * Revoke points for a given activity source.
     */
    public function revoke(int $userId, string $activityType, string $sourceType, int $sourceId): int
    {
        return PointTransaction::query()
            ->where('user_id', $userId)
            ->where('activity_type', $activityType)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->delete();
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

        $this->revoke(
            $userId,
            PointTransaction::TYPE_ATTENDANCE_PRESENT,
            AttendanceSession::class,
            (int) $session->id
        );
    }

    public function totalPointsForUser(int $userId): int
    {
        return (int) PointTransaction::query()
            ->where('user_id', $userId)
            ->sum('points');
    }

    /**
     * Build ranked leaderboard rows for a given class (or paket).
     * Ordering: highest total points, then latest activity, then lowest user_id.
     *
     * @return Collection<int, array{rank: int, user_id: int, name: string, kelas_id: ?int, total_points: int, last_activity_at: ?string}>
     */
    public function leaderboard(?int $kelasId = null, ?int $paketId = null): Collection
    {
        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->select(['users.id', 'users.name', 'users.kelas_id']);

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

        $aggregates = PointTransaction::query()
            ->selectRaw('user_id, COALESCE(SUM(points), 0) as total_points, MAX(occurred_at) as last_activity_at')
            ->whereIn('user_id', $students->pluck('id'))
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $sorted = $students->map(function (User $student) use ($aggregates): array {
            $agg = $aggregates->get($student->id);

            return [
                'user_id' => (int) $student->id,
                'name' => $student->name,
                'kelas_id' => $student->kelas_id ? (int) $student->kelas_id : null,
                'total_points' => $agg ? (int) $agg->total_points : 0,
                'last_activity_at' => $agg?->last_activity_at,
            ];
        })->sort(function (array $a, array $b): int {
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
     * Get student's rank and total points within their class.
     *
     * @return array{rank: ?int, total_students: int, total_points: int}
     */
    public function studentSummary(User $student): array
    {
        if (! $student->kelas_id) {
            return [
                'rank' => null,
                'total_students' => 0,
                'total_points' => $this->totalPointsForUser((int) $student->id),
            ];
        }

        $board = $this->leaderboard((int) $student->kelas_id);
        $entry = $board->firstWhere('user_id', (int) $student->id);

        return [
            'rank' => $entry['rank'] ?? null,
            'total_students' => $board->count(),
            'total_points' => $entry['total_points'] ?? 0,
        ];
    }
}
