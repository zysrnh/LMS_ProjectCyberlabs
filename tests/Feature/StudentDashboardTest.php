<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\ExamAccess;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_change_exam_access(): void
    {
        foreach (['guru', 'pengawas'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get('/admin')->assertOk()->assertDontSee('Tutup ujian');
            $this->patch('/admin/akses-ujian', ['open' => 0])->assertForbidden();
        }
        $this->assertTrue(ExamAccess::isOpen());
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin')->assertSee('Tutup ujian');
        $this->patch('/admin/akses-ujian', ['open' => 0])->assertRedirect('/admin');
        $this->get('/admin')->assertSee('Buka ujian');
        $this->assertFalse(ExamAccess::isOpen());
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->patch('/admin/akses-ujian', ['open' => 1])->assertRedirect('/admin');
        $this->assertTrue(ExamAccess::isOpen());
    }

    public function test_dashboard_and_grades_remain_available_while_exam_access_is_locked(): void
    {
        $this->get('/siswa/dashboard')->assertRedirect(route('student.login'));
        $package = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 8', 'paket_id' => $package->id]);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id, 'name' => 'Nadia Putri']);
        $exam = Ujian::create([
            'kelas_id' => $class->id, 'paket_id' => $package->id, 'durasi_menit' => 60, 'is_active' => true,
            'mata_pelajaran_id' => MataPelajaran::create(['nama' => 'Fisika'])->id,
        ]);
        $this->post('/ujian/identitas', ['name' => $student->name, 'kelas_id' => $class->id, 'paket_id' => $package->id])
            ->assertRedirect(route('student.dashboard'));
        $this->get('/siswa/dashboard')->assertOk()->assertSee('Halo, Nadia!')->assertSee(route('ujian.mapel'));
        ExamAccess::setOpen(false);
        $this->get('/')->assertOk()->assertSee('Ujian terkunci')->assertDontSee(route('ujian.identitas'));
        $this->get('/siswa/dashboard')->assertOk()->assertSee('Ujian terkunci')->assertDontSee(route('ujian.mapel'));
        $this->get('/ujian/identitas')->assertRedirect(route('student.dashboard'));
        $this->get('/ujian/mapel')->assertRedirect(route('student.dashboard'));
        $this->post(route('ujian.mulai', $exam))->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseCount('attempt', 0);
        $attempt = Attempt::create([
            'user_id' => $student->id, 'ujian_id' => $exam->id, 'status' => 'berlangsung',
            'started_at' => now()->subMinutes(5), 'ends_at' => now()->addMinutes(55),
        ]);
        $this->get('/siswa/dashboard')->assertSee('Lanjutkan ujian Fisika');
        $this->post(route('ujian.submit', $attempt))->assertRedirect(route('ujian.selesai.view', $attempt));
        $this->postJson(route('ujian.simpan', $attempt))->assertForbidden();
        $this->postJson(route('ujian.uploadVideo', $attempt))->assertForbidden();
        $this->get('/ujian/nilai')->assertOk()->assertSee('Fisika')->assertSee('Ujian terkunci');
        $this->get('/siswa/dashboard')->assertOk()->assertSee('Fisika')->assertDontSee('Lanjutkan ujian');
        ExamAccess::setOpen(true);
        $this->get('/ujian/mapel')->assertOk()->assertSee('Dashboard Ujian');
    }
}
