<?php

namespace Tests\Feature;

use App\Models\AcademicEvent;
use App\Models\AcademicSchedule;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AcademicScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_schedules_and_conflicts_are_rejected(): void
    {
        [$admin, $class, $subject, $teacher] = $this->fixtures();
        $row = ['kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id, 'teacher_id' => $teacher->id,
            'day' => 1, 'starts_at' => '07:30', 'ends_at' => '08:30'];
        $this->actingAs($admin)->post(route('admin.jadwal.store'), $row)->assertRedirect(route('admin.jadwal.index'));
        $schedule = AcademicSchedule::firstOrFail();
        $this->post(route('admin.jadwal.store'), array_merge($row, ['starts_at' => '08:00', 'ends_at' => '09:00']))
            ->assertSessionHasErrors('jadwal');
        $this->patch(route('admin.jadwal.update', $schedule), array_merge($row, ['ends_at' => '09:00']))
            ->assertSessionHasNoErrors();
        $this->get(route('admin.jadwal.index'))->assertOk()->assertSee($subject->nama);
        $this->delete(route('admin.jadwal.destroy', $schedule))->assertRedirect(route('admin.jadwal.index'));
        $this->assertDatabaseCount('academic_schedules', 0);
    }

    public function test_custom_workbook_can_be_exported_edited_and_imported(): void
    {
        [$admin, $class, $subject, $teacher] = $this->fixtures();
        $this->actingAs($admin);
        $response = $this->get(route('admin.jadwal.template'))->assertOk()->assertDownload('template-jadwal-csbi.xlsx');
        $path = tempnam(sys_get_temp_dir(), 'csbi');
        try {
            file_put_contents($path, $response->streamedContent());
            $book = IOFactory::load($path);
            $this->assertSame('Referensi', $book->getSheet(1)->getTitle());
            $book->getSheet(0)->fromArray([$class->id, 1, '07:30', '08:30', $subject->id, $teacher->id], null, 'A5');
            (new Xlsx($book))->save($path);
            $file = new UploadedFile($path, 'jadwal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post(route('admin.jadwal.import'), ['file' => $file])->assertSessionHasNoErrors();
            $this->assertDatabaseCount('academic_schedules', 1);
            $this->post(route('admin.jadwal.import'), ['file' => $file])->assertSessionHasNoErrors();
            $this->assertDatabaseCount('academic_schedules', 1);
            $this->get(route('admin.jadwal.export'))->assertDownload();
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_calendar_and_role_access(): void
    {
        [$admin, $class, $subject, $teacher] = $this->fixtures();
        $this->actingAs($admin)->post(route('admin.agenda.store'), [
            'title' => 'Libur semester', 'starts_on' => '2026-12-29', 'ends_on' => '2027-01-03',
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.dashboard', ['bulan' => '2027-01']))->assertOk()->assertSee('Libur semester');
        $this->actingAs($teacher)->get(route('admin.jadwal.index'))->assertOk();
        $this->post(route('admin.jadwal.store'), [])->assertForbidden();
        $this->delete(route('admin.agenda.destroy', AcademicEvent::firstOrFail()))->assertForbidden();
    }

    private function fixtures(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package->id);

        return [$admin, $class, $subject, $teacher];
    }
}
