<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Paket;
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
        $filters = ['tab' => 'siswa', 'tanggal' => $date, 'kelas_id' => $class->id];
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Unduh template absensi XLSX');
        $this->get(route('admin.absensi.index', $filters))->assertOk()
            ->assertSee('Template jadwal sesi XLSX')->assertSee('Template status harian XLSX');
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
}
