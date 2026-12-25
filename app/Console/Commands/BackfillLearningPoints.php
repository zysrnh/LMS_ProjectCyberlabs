<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Attempt;
use App\Models\MaterialProgress;
use App\Models\MaterialSubmission;
use App\Models\SessionAttendance;
use App\Services\LearningPointService;
use Illuminate\Console\Command;

class BackfillLearningPoints extends Command
{
    protected $signature = 'points:backfill';

    protected $description = 'Backfill learning points from existing completed activities idempotently without sending notifications.';

    public function handle(LearningPointService $points): int
    {
        $count = 0;

        MaterialProgress::query()
            ->whereNotNull('completed_at')
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $progress) {
                    $material = \App\Models\LearningMaterial::find($progress->learning_material_id);
                    if ($material) {
                        $tx = $points->awardMaterialRead((int) $progress->user_id, $material, $progress->completed_at);
                        if ($tx?->wasRecentlyCreated) {
                            $count++;
                        }
                    }
                }
            });

        MaterialProgress::query()
            ->whereNotNull('quiz_result')
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $progress) {
                    $material = \App\Models\LearningMaterial::find($progress->learning_material_id);
                    if ($material) {
                        $tx = $points->awardMaterialQuizCompleted((int) $progress->user_id, $material, $progress->updated_at);
                        if ($tx?->wasRecentlyCreated) {
                            $count++;
                        }
                    }
                }
            });

        MaterialSubmission::query()
            ->with('material')
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $submission) {
                    if ($submission->material) {
                        $tx = $points->awardAssignmentSubmitted((int) $submission->user_id, $submission->material, $submission->submitted_at ?? $submission->created_at);
                        if ($tx?->wasRecentlyCreated) {
                            $count++;
                        }
                    }
                }
            });

        Attempt::query()
            ->with('ujian.mataPelajaran')
            ->whereIn('status', ['selesai', 'menunggu_penilaian'])
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $attempt) {
                    if ($attempt->ujian) {
                        $tx = $points->awardExamCompleted((int) $attempt->user_id, $attempt->ujian, $attempt->submitted_at ?? $attempt->updated_at);
                        if ($tx?->wasRecentlyCreated) {
                            $count++;
                        }
                    }
                }
            });

        SessionAttendance::query()
            ->with('session')
            ->where('status', 'hadir')
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $attendance) {
                    if ($attendance->session) {
                        $before = \App\Models\PointTransaction::count();
                        $points->syncAttendanceStatus((int) $attendance->user_id, $attendance->session, 'hadir', $attendance->created_at);
                        if (\App\Models\PointTransaction::count() > $before) {
                            $count++;
                        }
                    }
                }
            });

        Attendance::query()
            ->whereNotNull('kelas_id')
            ->where('status', 'hadir')
            ->chunkById(200, function ($rows) use ($points, &$count): void {
                foreach ($rows as $attendance) {
                    $before = \App\Models\PointTransaction::count();
                    $points->syncDailyAttendanceStatus((int) $attendance->user_id, $attendance, 'hadir');
                    if (\App\Models\PointTransaction::count() > $before) {
                        $count++;
                    }
                }
            });

        $this->info("Backfill selesai. {$count} transaksi poin baru ditambahkan.");

        return self::SUCCESS;
    }
}
