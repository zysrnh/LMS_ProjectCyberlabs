<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\AttendanceSession;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AttendanceWorkbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_and_import_attendance_template(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $date = now('Asia/Jakarta')->toDateString();
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        AttendanceSession::create(['kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id,
            'teacher_id' => User::factory()->create(['role' => 'guru'])->id,
            'scheduled_on' => $date, 'starts_at' => '08:00', 'ends_at' => '09:00']);
        $filters = ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id];
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Jadwal & Kalender');
        $this->get(route('admin.absensi.index', $filters))->assertOk()
            ->assertSee('Jadwal & Kalender')->assertDontSee('Import status absensi XLSX');
        $response = $this->get(route('admin.absensi.template', $filters))->assertOk()->assertDownload();
        $path = tempnam(sys_get_temp_dir(), 'csbi');
        try {
            file_put_contents($path, $response->streamedContent());
            $book = IOFactory::load($path);
            $this->assertSame('Contoh', $book->getSheet(1)->getTitle());
            $this->assertSame('Hadir', $book->getSheetByName('Contoh')->getCell('C5')->getValue());
            $this->assertSame($student->id, (int) $book->getActiveSheet()->getCell('A5')->getValue());
            $book->getActiveSheet()->setCellValue('C5', 'hadir');
            (new Xlsx($book))->save($path);
            $file = new UploadedFile($path, 'absensi.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post(route('admin.absensi.import'), $filters + ['file' => $file])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('attendances', ['user_id' => $student->id, 'status' => 'hadir', 'attendance_date' => $date]);
            $this->post(route('admin.absensi.import'), array_merge($filters, ['tanggal' => now('Asia/Jakarta')->subDay()->toDateString(), 'file' => $file]))
                ->assertSessionHasErrors('file');
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_teacher_cannot_download_or_import_admin_workbooks(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($teacher)->get(route('admin.absensi.template'))->assertForbidden();
        $this->post(route('admin.absensi.import'))->assertForbidden();
    }

    public function test_admin_can_download_a_formatted_attendance_recap(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $date = now('Asia/Jakarta')->toDateString();
        Attendance::create([
            'user_id' => $student->id,
            'kelas_id' => $class->id,
            'recorded_by' => $admin->id,
            'attendance_date' => $date,
            'status' => 'hadir',
        ]);
        $teacher = User::factory()->create(['role' => 'guru']);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $session = AttendanceSession::create([
            'kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id,
            'scheduled_on' => $date, 'starts_at' => '08:00', 'ends_at' => '09:00',
        ]);
        SessionAttendance::create(['attendance_session_id' => $session->id, 'user_id' => $student->id, 'recorded_by' => $teacher->id, 'status' => 'izin']);

        $response = $this->actingAs($admin)->get(route('admin.absensi.recap', [
            'tab' => 'siswa', 'mulai' => $date, 'sampai' => $date, 'kelas_id' => $class->id,
        ]))->assertOk()->assertDownload();
        $path = tempnam(sys_get_temp_dir(), 'csbi-recap');
        try {
            file_put_contents($path, $response->streamedContent());
            $book = IOFactory::load($path);
            $this->assertSame(['Ringkasan', 'Detail', 'Petunjuk'], $book->getSheetNames());
            $this->assertSame('CSBI  |  REKAP ABSENSI', $book->getSheetByName('Ringkasan')->getCell('A1')->getValue());
            $this->assertSame($student->name, $book->getSheetByName('Ringkasan')->getCell('B6')->getValue());
            $this->assertSame('Hadir', $book->getSheetByName('Detail')->getCell('H6')->getValue());
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }
}
