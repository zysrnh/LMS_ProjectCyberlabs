<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AttendanceSessionTest extends TestCase
{
    use RefreshDatabase;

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
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }
}
