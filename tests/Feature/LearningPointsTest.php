<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\MaterialProgress;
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

    public function test_awards_points_once_per_activity_and_handles_attendance_changes(): void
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

        // Award each activity twice to verify idempotency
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

        $this->assertSame(75, $service->totalPointsForUser($siswa->id)); // 10 + 15 + 20 + 25 + 5

        // Revoke attendance when changed to izin, then restore when changed back to hadir
        $service->syncAttendanceStatus($siswa->id, $session, 'izin');
        $this->assertSame(70, $service->totalPointsForUser($siswa->id));

        $service->syncAttendanceStatus($siswa->id, $session, 'hadir');
        $this->assertSame(75, $service->totalPointsForUser($siswa->id));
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

        // Running backfill a second time must not duplicate points
        $this->artisan('points:backfill')->assertSuccessful();
        $this->assertSame(5, PointTransaction::where('user_id', $siswa->id)->count());
        $this->assertSame(75, app(LearningPointService::class)->totalPointsForUser($siswa->id));
    }

    public function test_leaderboard_ordering_and_access_control(): void
    {
        $paket = Paket::create(['nama' => 'Paket C', 'is_active' => true]);
        $kelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 10']);
        $otherKelas = Kelas::create(['paket_id' => $paket->id, 'nama' => 'Kelas 11']);

        $s1 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Satu']);
        $s2 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siswa Dua']);

        $service = app(LearningPointService::class);
        $service->award($s1->id, PointTransaction::TYPE_MATERIAL_READ, LearningMaterial::class, 1, 'Read 1', now()->subMinute());
        $service->award($s2->id, PointTransaction::TYPE_MATERIAL_READ, LearningMaterial::class, 1, 'Read 1', now());

        $board = $service->leaderboard($kelas->id);
        $this->assertSame($s2->id, $board[0]['user_id']); // same points, s2 has newer activity
        $this->assertSame(1, $board[0]['rank']);
        $this->assertSame(2, $board[1]['rank']);

        // Student leaderboard page
        $this->withSession(['siswa_id' => $s1->id])
            ->get(route('student.leaderboard'))
            ->assertOk()
            ->assertSee('Siswa Dua')
            ->assertDontSee($s2->email);

        // Admin leaderboard page
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.leaderboard.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('Siswa Dua');

        // Guru forbidden on unassigned class
        $guru = User::factory()->create(['role' => 'guru']);
        $this->actingAs($guru)
            ->get(route('admin.leaderboard.index', ['kelas_id' => $otherKelas->id]))
            ->assertForbidden();
    }
}
