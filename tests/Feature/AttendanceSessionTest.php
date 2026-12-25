<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AttendanceSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_opens_own_meeting_attendance_as_a_draft(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package);
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $otherTeacher->paketAjar()->attach($package);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $session = AttendanceSession::create([
            'kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id,
            'scheduled_on' => now('Asia/Jakarta')->toDateString(), 'starts_at' => '08:00', 'ends_at' => '09:00',
        ]);

        $this->actingAs($teacher)->get(route('admin.absensi.index'))->assertOk()->assertSee('Pertemuan hari ini')->assertSee('Matematika');
        $this->get(route('admin.absensi.index', [
            'tab' => 'siswa', 'tanggal' => $session->scheduled_on->toDateString(),
            'kelas_id' => $class->id, 'sesi_id' => $session->id, 'mulai' => 1,
        ]))->assertOk()->assertSee('Semua siswa')->assertSee($student->name);
        $this->assertDatabaseCount('session_attendances', 0);
        $this->actingAs($otherTeacher)->post(route('admin.absensi.sessions.store', $session), [
            'records' => [$student->id => 'hadir'],
        ])->assertForbidden();
        $this->actingAs($teacher)->post(route('admin.absensi.sessions.store', $session), [
            'records' => [$student->id => 'izin'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('session_attendances', ['attendance_session_id' => $session->id, 'user_id' => $student->id, 'status' => 'izin']);
    }

    public function test_parallel_meetings_in_different_classes_and_packages_are_allowed(): void
    {
        $packageA = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $packageB = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $classA = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $packageA->id]);
        $classA2 = Kelas::create(['nama' => 'Kelas 2', 'paket_id' => $packageA->id]);
        $classB = Kelas::create(['nama' => 'Kelas 7', 'paket_id' => $packageB->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $admin = User::factory()->create(['role' => 'admin']);
        $row = ['mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id, 'starts_at' => '07:30', 'ends_at' => '08:30'];
        $rows = array_map(fn ($class): array => $row + ['kelas_id' => $class->id], [$classA, $classA2, $classB]);

        $this->actingAs($admin)->post(route('admin.jadwal.sessions.batch'), [
            'scheduled_on' => '2026-12-21', 'meetings' => $rows,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendance_sessions', 3);
        $this->post(route('admin.jadwal.sessions.store'), array_merge($row, [
            'kelas_id' => $classA->id, 'scheduled_on' => '2026-12-21', 'starts_at' => '08:00', 'ends_at' => '09:00',
        ]))->assertSessionHasErrors('scheduled_on');
        $this->assertDatabaseCount('attendance_sessions', 3);
    }

    public function test_admin_can_save_multiple_subjects_for_one_date_atomically(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $math = MataPelajaran::create(['nama' => 'Matematika']);
        $language = MataPelajaran::create(['nama' => 'Bahasa Indonesia']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $admin = User::factory()->create(['role' => 'admin']);
        $rows = [
            ['kelas_id' => $class->id, 'mata_pelajaran_id' => $math->id, 'teacher_id' => $teacher->id, 'starts_at' => '07:30', 'ends_at' => '08:30'],
            ['kelas_id' => $class->id, 'mata_pelajaran_id' => $language->id, 'teacher_id' => $teacher->id, 'starts_at' => '08:30', 'ends_at' => '09:30'],
        ];
        $this->actingAs($admin)->post(route('admin.jadwal.sessions.batch'), [
            'scheduled_on' => '2026-12-21', 'meetings' => $rows,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('attendance_sessions', 2);
        $rows[1]['starts_at'] = '08:00';
        $this->post(route('admin.jadwal.sessions.batch'), [
            'scheduled_on' => '2026-12-22', 'meetings' => $rows,
        ])->assertSessionHasErrors('scheduled_on');
        $this->assertDatabaseCount('attendance_sessions', 2);
        $this->get(route('admin.jadwal.index', ['bulan' => '2026-12', 'tanggal' => '2026-12-21']))
            ->assertOk()->assertSee('Tambah mapel')->assertDontSee('<dialog', false);
        $this->actingAs($teacher)->post(route('admin.jadwal.sessions.batch'))->assertForbidden();
    }

    public function test_admin_can_manage_meetings_from_calendar(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'scheduled_on' => '2026-12-21', 'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id,
            'starts_at' => '07:30', 'ends_at' => '08:30',
        ];
        $this->actingAs($admin)->post(route('admin.jadwal.sessions.store'), $data)->assertSessionHasNoErrors();
        $session = AttendanceSession::sole();
        $this->get(route('admin.jadwal.index', ['bulan' => '2026-12', 'tanggal' => '2026-12-21']))
            ->assertOk()->assertSee('Kalender pertemuan')->assertSee('Matematika');
        $this->post(route('admin.jadwal.sessions.store'), $data)->assertSessionHasErrors('scheduled_on');
        $this->patch(route('admin.jadwal.sessions.update', $session), array_merge($data, ['ends_at' => '09:00']))
            ->assertSessionHasNoErrors();
        $this->delete(route('admin.jadwal.sessions.destroy', $session))->assertRedirect();
        $this->assertDatabaseCount('attendance_sessions', 0);
        $this->actingAs($teacher)->post(route('admin.jadwal.sessions.store'), $data)->assertForbidden();
    }

    public function test_dated_schedule_import_and_session_attendance(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $date = now('Asia/Jakarta')->toDateString();
        $this->actingAs($admin);
        $response = $this->get(route('admin.jadwal.sessions.template'))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'csbi');
        try {
            file_put_contents($path, $response->streamedContent());
            $book = IOFactory::load($path);
            $book->getSheetByName('Jadwal')->fromArray([$date, $class->id, '07:30', '08:30', $subject->id, $teacher->id], null, 'A5');
            (new Xlsx($book))->save($path);
            $file = new UploadedFile($path, 'jadwal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post(route('admin.jadwal.sessions.import'), ['file' => $file])->assertSessionHasNoErrors();
            $this->post(route('admin.jadwal.sessions.import'), ['file' => $file])->assertSessionHasNoErrors();
            $session = AttendanceSession::sole();
            $this->get(route('admin.absensi.index', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'sesi_id' => $session->id]))
                ->assertOk()->assertSee('Absensi sesi · Matematika');
            $this->post(route('admin.absensi.sessions.store', $session), ['records' => [$student->id => 'hadir']])
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('session_attendances', ['attendance_session_id' => $session->id, 'user_id' => $student->id, 'status' => 'hadir']);
            $this->get(route('admin.absensi.index', ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id, 'sesi_id' => $session->id]))
                ->assertOk()->assertSee('100%');
            $entry = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
            $entry->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
            $this->withSession(['student_pin_id' => $student->id, 'siswa_id' => $student->id, 'student_pin_version' => $entry->pinVersion()])
                ->get(route('student.attendance'))->assertOk()->assertSee('Absensi pertemuan')
                ->assertSee('Riwayat kehadiran')->assertSee('Matematika')
                ->assertDontSee('Belum ada absensi tercatat.');
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_teacher_can_update_meeting_link_and_student_can_see_it(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'IPA']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package);
        $otherTeacher->paketAjar()->attach($package);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $entry = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
        $entry->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();

        $session = AttendanceSession::create([
            'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'scheduled_on' => now('Asia/Jakarta')->toDateString(),
            'starts_at' => '09:00:00',
            'ends_at' => '10:00:00',
        ]);

        // Unassigned teacher cannot update link
        $this->actingAs($otherTeacher)->patch(route('admin.jadwal.sessions.link', $session), [
            'meeting_url' => 'https://zoom.us/j/999',
        ])->assertForbidden();

        // Assigned teacher updates link & topic
        $this->actingAs($teacher)->patch(route('admin.jadwal.sessions.link', $session), [
            'meeting_url' => 'https://zoom.us/j/123456',
            'meeting_notes' => 'Bahas Tata Surya',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_sessions', [
            'id' => $session->id,
            'meeting_url' => 'https://zoom.us/j/123456',
            'meeting_notes' => 'Bahas Tata Surya',
        ]);

        // Student sees Zoom link & topic on dashboard and attendance page
        $this->withSession(['student_pin_id' => $student->id, 'siswa_id' => $student->id, 'student_pin_version' => $entry->pinVersion()])
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('https://zoom.us/j/123456')
            ->assertSee('Bahas Tata Surya');

        $this->get(route('student.attendance'))
            ->assertOk()
            ->assertSee('https://zoom.us/j/123456')
            ->assertSee('Bahas Tata Surya');
    }
}
