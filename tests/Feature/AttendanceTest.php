<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_records_own_attendance_and_only_manages_assigned_students(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $otherPackage = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $otherClass = Kelas::create(['nama' => 'Kelas 7', 'paket_id' => $otherPackage->id]);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $otherStudent = User::factory()->create(['role' => 'siswa', 'kelas_id' => $otherClass->id]);
        $date = now('Asia/Jakarta')->toDateString();
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        AttendanceSession::create(['kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id,
            'scheduled_on' => $date, 'starts_at' => '08:00', 'ends_at' => '09:00']);

        $this->actingAs($teacher)->get('/admin/absensi')->assertOk()->assertSee('Absensi saya hari ini');
        $this->post('/admin/absensi/guru/catat', ['action' => 'out'])->assertSessionHasErrors('action');
        $this->post('/admin/absensi/guru/catat', ['action' => 'in'])->assertRedirect();
        $this->post('/admin/absensi/guru/catat', ['action' => 'out'])->assertRedirect();
        $record = Attendance::where('user_id', $teacher->id)->sole();
        $this->assertNotNull($record->checked_in_at);
        $this->assertNotNull($record->checked_out_at);
        $this->get('/admin/absensi?tab=siswa&kelas_id='.$class->id)->assertOk()->assertSee($student->name)->assertDontSee($otherStudent->name)->assertSee('0%');
        $this->post('/admin/absensi', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'records' => [$student->id => 'hadir']])->assertRedirect();
        $this->assertDatabaseHas('attendances', ['user_id' => $student->id, 'kelas_id' => $class->id, 'status' => 'hadir']);
        $this->get('/admin/absensi?tab=siswa&kelas_id='.$class->id)->assertOk()->assertSee('100%');
        $this->post('/admin/absensi', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'records' => [$student->id => null]])->assertRedirect();
        $this->assertDatabaseMissing('attendances', ['user_id' => $student->id]);
        $this->post('/admin/absensi', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'records' => [$otherStudent->id => 'alpa']])->assertForbidden();
        $this->post('/admin/absensi', ['tab' => 'guru', 'tanggal' => $date, 'records' => [$teacher->id => 'izin']])->assertForbidden();
        $this->assertDatabaseMissing('attendances', ['user_id' => $otherStudent->id]);
    }

    public function test_student_sees_only_own_attendance_and_admin_can_correct_it(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $entry = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
        $entry->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
        $admin = User::factory()->create(['role' => 'admin']);
        $date = now('Asia/Jakarta')->toDateString();
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        AttendanceSession::create(['kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id, 'teacher_id' => User::factory()->create(['role' => 'guru'])->id,
            'scheduled_on' => $date, 'starts_at' => '08:00', 'ends_at' => '09:00']);
        $this->actingAs($admin)->post('/admin/absensi', [
            'tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'records' => [$student->id => 'sakit'],
        ])->assertRedirect();
        $this->get('/siswa/absensi')->assertRedirect(route('student.login'));
        $this->withSession(['student_pin_id' => $student->id, 'siswa_id' => $student->id, 'student_pin_version' => $entry->pinVersion()])
            ->get('/siswa/absensi')->assertOk()->assertSee('Sakit');
    }

    public function test_daily_attendance_requires_a_schedule_and_only_admin_can_edit_past_dates(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $date = now('Asia/Jakarta')->subDay()->toDateString();
        $payload = ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'records' => [$student->id => 'hadir']];

        $this->actingAs($admin)->post(route('admin.absensi.store'), $payload)->assertSessionHasErrors('tanggal');
        $session = AttendanceSession::create(['kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id,
            'teacher_id' => $teacher->id, 'scheduled_on' => $date, 'starts_at' => '08:00', 'ends_at' => '09:00']);
        $this->actingAs($teacher)->post(route('admin.absensi.store'), $payload)->assertForbidden();
        $this->post(route('admin.absensi.sessions.store', $session), ['records' => [$student->id => 'hadir']])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.absensi.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['user_id' => $student->id, 'attendance_date' => $date, 'status' => 'hadir']);
        $this->post(route('admin.absensi.sessions.store', $session), ['records' => [$student->id => 'hadir']])->assertSessionHasNoErrors();
        $this->post(route('admin.absensi.sessions.store', $session), ['records' => [$student->id => null]])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('session_attendances', ['attendance_session_id' => $session->id, 'user_id' => $student->id]);
    }
}
