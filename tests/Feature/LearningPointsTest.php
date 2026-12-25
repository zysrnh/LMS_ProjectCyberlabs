<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\MaterialSubmission;
use App\Models\Paket;
use App\Models\PointTransaction;
use App\Models\SessionAttendance;
use App\Models\Ujian;
use App\Models\User;
use App\Services\LearningPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_awards_points_once_per_activity_and_handles_attendance_revocation_and_restore(): void
    {
        $paket = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $kelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 6']);
        $mapel = MataPelajaran::create(['nama' => 'Matematika']);
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $material = LearningMaterial::create([
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'user_id' => $guru->id,
            'title' => 'Pecahan',
            'chapter' => 'Bab 1',
            'files' => [],
            'material_type' => 'materi',
            'is_published' => true,
        ]);

        $ujian = Ujian::create([
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UAS Matematika',
            'durasi_menit' => 60,
        ]);

        $session = AttendanceSession::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'teacher_id' => $guru->id,
            'scheduled_on' => now()->toDateString(),
            'starts_at' => '08:00:00',
            'ends_at' => '09:00:00',
        ]);

        $service = app(LearningPointService::class);

        $service->awardMaterialRead($siswa->id, $material);
        $service->awardMaterialRead($siswa->id, $material);
        $service->awardAssignmentSubmitted($siswa->id, $material);
        $service->awardAssignmentSubmitted($siswa->id, $material);
        $service->awardMaterialQuizCompleted($siswa->id, $material);
        $service->awardMaterialQuizCompleted($siswa->id, $material);
        $service->awardExamCompleted($siswa->id, $ujian);
        $service->awardExamCompleted($siswa->id, $ujian);
        $service->syncAttendanceStatus($siswa->id, $session, 'hadir');
        $service->syncAttendanceStatus($siswa->id, $session, 'hadir');

        $this->assertSame(75, $service->totalPointsForUser($siswa->id));

        // Revoke attendance -> soft-revoked in ledger with reason, excluded from total
        $service->syncAttendanceStatus($siswa->id, $session, 'izin');
        $this->assertSame(70, $service->totalPointsForUser($siswa->id));
        $revokedTx = PointTransaction::where('user_id', $siswa->id)
            ->where('activity_type', PointTransaction::TYPE_ATTENDANCE_PRESENT)
            ->first();
        $this->assertNotNull($revokedTx?->revoked_at);
        $this->assertStringContainsString('Izin', (string) $revokedTx?->revoked_reason);

        // Restore attendance -> restored on same row without duplication
        $service->syncAttendanceStatus($siswa->id, $session, 'hadir');
        $this->assertSame(75, $service->totalPointsForUser($siswa->id));
        $this->assertSame(5, PointTransaction::where('user_id', $siswa->id)->count());
        $this->assertNull($revokedTx->fresh()->revoked_at);
    }

    public function test_backfill_is_idempotent(): void
    {
        $paket = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $kelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 7']);
        $mapel = MataPelajaran::create(['nama' => 'IPA']);
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $material = LearningMaterial::create([
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'user_id' => $guru->id,
            'title' => 'Ekosistem',
            'chapter' => 'Bab 1',
            'files' => [],
            'material_type' => 'lkpd',
            'is_published' => true,
        ]);

        $progress = $material->progress()->create([
            'user_id' => $siswa->id,
            'last_opened_at' => now(),
            'completed_at' => now(),
        ]);
        $progress->quiz_result = ['correct' => 1, 'total' => 1];
        $progress->save();

        MaterialSubmission::create([
            'learning_material_id' => $material->id,
            'user_id' => $siswa->id,
            'file_path' => 'materi/submissions/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'submitted_at' => now(),
        ]);

        $ujian = Ujian::create([
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UAS IPA',
            'durasi_menit' => 60,
        ]);

        Attempt::create([
            'user_id' => $siswa->id,
            'ujian_id' => $ujian->id,
            'status' => 'selesai',
            'submitted_at' => now(),
        ]);

        $session = AttendanceSession::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'teacher_id' => $guru->id,
            'scheduled_on' => now()->toDateString(),
            'starts_at' => '08:00:00',
            'ends_at' => '09:00:00',
        ]);

        SessionAttendance::create([
            'attendance_session_id' => $session->id,
            'user_id' => $siswa->id,
            'status' => 'hadir',
        ]);

        $this->artisan('points:backfill')->assertSuccessful();
        $this->assertSame(75, app(LearningPointService::class)->totalPointsForUser($siswa->id));

        $this->artisan('points:backfill')->assertSuccessful();
        $this->assertSame(5, PointTransaction::where('user_id', $siswa->id)->count());
        $this->assertSame(75, app(LearningPointService::class)->totalPointsForUser($siswa->id));
    }

    public function test_streak_analytics_admin_layout_and_access_control(): void
    {
        $paket = Paket::create(['nama' => 'Paket C', 'is_active' => true]);
        $kelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 10']);
        $otherKelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 11']);

        $s1 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Satu']);
        $s2 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Dua']);

        $service = app(LearningPointService::class);
        // s1: 3-day active streak (today, yesterday, 2 days ago)
        $service->award($s1->id, PointTransaction::TYPE_MATERIAL_READ, LearningMaterial::class, 1, 'Materi Bab 1', now('Asia/Jakarta')->subDays(2));
        $service->award($s1->id, PointTransaction::TYPE_MATERIAL_READ, LearningMaterial::class, 2, 'Materi Bab 2', now('Asia/Jakarta')->subDay());
        $service->award($s1->id, PointTransaction::TYPE_MATERIAL_READ, LearningMaterial::class, 3, 'Materi Bab 3', now('Asia/Jakarta'));

        // s2: higher points (25 + 15 = 40) on 1 day only
        $service->award($s2->id, PointTransaction::TYPE_EXAM_COMPLETED, Ujian::class, 1, 'Ujian Matematika', now('Asia/Jakarta'));
        $service->award($s2->id, PointTransaction::TYPE_ASSIGNMENT_SUBMITTED, LearningMaterial::class, 1, 'Tugas Bab 1', now('Asia/Jakarta'));

        $pointsBoard = $service->leaderboard($kelas->id, null, null, 'points');
        $this->assertSame($s2->id, $pointsBoard[0]['user_id']);
        $this->assertSame(40, $pointsBoard[0]['total_points']);

        $streakBoard = $service->leaderboard($kelas->id, null, null, 'streak');
        $this->assertSame($s1->id, $streakBoard[0]['user_id']);
        $this->assertSame(3, $streakBoard[0]['current_streak']);
        $this->assertSame(3, $streakBoard[0]['best_streak']);

        $analytics = $service->analytics($pointsBoard);
        $this->assertSame(2, $analytics['summary']['total_students']);
        $this->assertSame(70, $analytics['summary']['total_points']);
        $this->assertSame(35.0, $analytics['summary']['avg_points']);
        $this->assertSame(3, $analytics['summary']['highest_streak']);
        $this->assertCount(7, $analytics['daily_7']);
        $this->assertCount(30, $analytics['daily_30']);
        $this->assertCount(2, $analytics['top_students']);

        // Student leaderboard page
        $this->withSession(['siswa_id' => $s1->id])
            ->get(route('student.leaderboard'))
            ->assertOk()
            ->assertSee('Siswa Dua')
            ->assertDontSee($s2->email)
            ->assertDontSee('Dummy');

        // Admin leaderboard page uses CSBI admin layout (admin-shell), not Breeze layout
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.leaderboard.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('admin-shell')
            ->assertSee('Siswa Dua')
            ->assertDontSee('Dummy');

        // Empty state on class with no students
        $this->actingAs($admin)
            ->get(route('admin.leaderboard.index', ['kelas_id' => $otherKelas->id]))
            ->assertOk()
            ->assertSee('admin-shell');

        // Guru forbidden on unassigned class
        $guru = User::factory()->create(['role' => 'guru']);
        $this->actingAs($guru)
            ->get(route('admin.leaderboard.index', ['kelas_id' => $otherKelas->id]))
            ->assertForbidden();
    }

    public function test_http_attendance_and_exam_reset_sync_points(): void
    {
        $paket = Paket::create(['nama' => 'Paket D', 'is_active' => true]);
        $kelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 8']);
        $mapel = MataPelajaran::create(['nama' => 'Bahasa Indonesia']);
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $today = now('Asia/Jakarta')->toDateString();
        $session = AttendanceSession::create([
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'teacher_id' => $guru->id,
            'scheduled_on' => $today,
            'starts_at' => '08:00:00',
            'ends_at' => '09:00:00',
        ]);

        // 1. Session attendance HTTP flow
        $this->actingAs($admin)
            ->post(route('admin.absensi.sessions.store', $session), [
                'records' => [$siswa->id => 'hadir'],
            ])
            ->assertRedirect();
        $this->assertSame(5, app(LearningPointService::class)->totalPointsForUser($siswa->id));

        $this->actingAs($admin)
            ->post(route('admin.absensi.sessions.store', $session), [
                'records' => [$siswa->id => 'izin'],
            ])
            ->assertRedirect();
        $this->assertSame(0, app(LearningPointService::class)->totalPointsForUser($siswa->id));

        // 2. Daily attendance HTTP flow
        $this->actingAs($admin)
            ->post(route('admin.absensi.store'), [
                'tab' => 'siswa',
                'tanggal' => $today,
                'kelas_id' => $kelas->id,
                'records' => [$siswa->id => 'hadir'],
            ])
            ->assertRedirect();
        $this->assertSame(5, app(LearningPointService::class)->totalPointsForUser($siswa->id));

        // 3. Exam reset revokes exam points
        $ujian = Ujian::create([
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UAS B.Indo',
            'durasi_menit' => 60,
        ]);
        $attempt = Attempt::create([
            'user_id' => $siswa->id,
            'ujian_id' => $ujian->id,
            'status' => 'selesai',
            'submitted_at' => now(),
        ]);
        app(LearningPointService::class)->awardExamCompleted($siswa->id, $ujian);
        $this->assertSame(30, app(LearningPointService::class)->totalPointsForUser($siswa->id));

        $this->actingAs($admin)
            ->delete(route('admin.hasil.destroy', $attempt))
            ->assertRedirect();
        $this->assertSame(5, app(LearningPointService::class)->totalPointsForUser($siswa->id));
    }
}
