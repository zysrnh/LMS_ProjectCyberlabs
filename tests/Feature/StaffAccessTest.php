<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_admin_replaces_the_shared_grader_without_elevating_it(): void
    {
        $old = User::factory()->create(['name' => 'Guru Penilai', 'email' => 'guru@lms.test', 'role' => 'guru']);
        $old->paketAjar()->attach(Paket::create(['nama' => 'Paket A']));
        $this->seed(\Database\Seeders\AdminOperasionalSeeder::class);
        $this->assertSame('nonaktif', $old->refresh()->role);
        $this->assertCount(0, $old->paketAjar);
        $this->post('/login', ['email' => $old->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $admin = User::where('email', 'admin@lms.test')->sole();
        $this->assertSame('admin', $admin->role);
        $this->actingAs($admin)->get('/admin/siswa')->assertOk();
        $attempt = $this->submission('B');
        $this->patch('/admin/hasil/'.$attempt->id.'/nilai')->assertForbidden();
    }

    private function submission(string $letter): Attempt
    {
        $package = Paket::create(['nama' => "Paket $letter"]);
        $class = Kelas::create(['nama' => "Kelas $letter", 'paket_id' => $package->id]);
        $exam = Ujian::create([
            'kelas_id' => $class->id, 'paket_id' => $package->id, 'durasi_menit' => 60,
            'mata_pelajaran_id' => MataPelajaran::create(['nama' => "Mapel $letter"])->id,
        ]);
        $student = User::factory()->create(['name' => "Murid $letter", 'role' => 'siswa', 'kelas_id' => $class->id]);

        return Attempt::create([
            'user_id' => $student->id, 'ujian_id' => $exam->id, 'status' => 'selesai',
            'submitted_at' => now(),
        ]);
    }

    public function test_teacher_access_is_limited_to_assigned_packages(): void
    {
        $a = $this->submission('A');
        $b = $this->submission('B');
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($teacher);
        $this->get('/admin')->assertOk()->assertSee('Belum ada paket mengajar')->assertDontSee('Murid A');
        $teacher->paketAjar()->attach($a->ujian->paket_id);
        foreach (['/admin', '/admin/siswa', '/admin/hasil?q=Murid', '/admin/ujian?q=Mapel', '/admin/hasil'] as $url) {
            $this->get($url)->assertOk()->assertSee('Paket A')->assertDontSee('Paket B')->assertDontSee('Murid B');
        }
        $this->get('/admin')->assertSee('Murid A')->assertViewHas('stats', fn ($stats) => $stats['siswa'] === 1 && $stats['selesai'] === 1);
        $this->get('/admin/ujian/'.$a->ujian_id)->assertOk()->assertDontSee('Mapel B');
        $this->get('/admin/hasil/'.$a->id)->assertOk();
        $this->get('/admin/akses')->assertForbidden();
        $file = tempnam(sys_get_temp_dir(), 'staff-export');
        try {
            file_put_contents($file, $this->get('/admin/hasil/export')->assertOk()->streamedContent());
            $report = IOFactory::load($file);
            $this->assertSame(['Semua Hasil', 'Paket A'], $report->getSheetNames());
            $rows = json_encode($report->getSheet(0)->toArray());
            $this->assertStringContainsString('Murid A', $rows);
            $this->assertStringNotContainsString('Murid B', $rows);
        } finally {
            unlink($file);
        }
        $this->get('/admin/hasil/export?paket_id='.$b->ujian->paket_id)->assertForbidden();
        $this->get('/admin/siswa?kelas_id='.$b->ujian->kelas_id)->assertForbidden();
        $this->get('/admin/ujian/'.$b->ujian_id)->assertForbidden();
        $this->get('/admin/hasil/'.$b->id)->assertForbidden();
        $this->patch('/admin/hasil/'.$b->id.'/nilai')->assertForbidden();
        $this->delete('/admin/hasil/'.$b->id)->assertForbidden();
        $this->patch('/admin/ujian/urutan', ['urutan' => [$a->ujian_id => 3, $b->ujian_id => 4]])->assertForbidden();
        $this->post('/admin/hasil/publikasikan')->assertRedirect();
        $this->assertTrue($a->refresh()->is_published);
        $this->assertFalse($b->refresh()->is_published);
        $teacher->paketAjar()->attach($b->ujian->paket_id);
        $this->get('/admin')->assertSee('Murid A')->assertSee('Murid B');
    }

    public function test_observer_can_view_but_cannot_manage_or_grade(): void
    {
        $a = $this->submission('A');
        $this->actingAs(User::factory()->create(['role' => 'pengawas']));
        $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Murid A');
        $this->get('/admin/paket')->assertOk();
        $this->get('/admin/hasil/'.$a->id)->assertOk()->assertDontSee('Reset Ujian');
        $this->get('/admin/ujian/'.$a->ujian_id)->assertOk()->assertDontSee('Simpan Perubahan');
        $this->post('/admin/hasil/publikasikan')->assertForbidden();
        $this->patch('/admin/hasil/'.$a->id.'/nilai')->assertForbidden();
        $this->patch('/admin/ujian/urutan')->assertForbidden();
        $this->get('/admin/akses')->assertForbidden();
    }

    public function test_only_superadmin_can_delegate_admin_and_observer_roles(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $package = Paket::create(['nama' => 'Paket C']);
        $this->actingAs($admin)->get('/admin/akses')->assertOk()->assertSee($teacher->name);
        $this->patch('/admin/akses/'.$teacher->id, ['role' => 'guru', 'packages' => [$package->id]])->assertRedirect();
        $this->assertTrue($teacher->paketAjar->contains($package));
        $this->patch('/admin/akses/'.$teacher->id, ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->patch('/admin/akses/'.$super->id, ['role' => 'guru'])->assertForbidden();
        $this->actingAs($super)->get('/admin/akses')->assertOk()->assertSee('Pengawas');
        $this->post('/admin/akses', [
            'name' => 'Staf Baru', 'email' => 'staf@example.test', 'role' => 'admin',
            'password' => 'contoh-sandi-123', 'password_confirmation' => 'contoh-sandi-123',
        ])->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', ['email' => 'staf@example.test', 'role' => 'admin']);
        $this->patch('/admin/akses/'.$teacher->id, ['role' => 'pengawas'])->assertRedirect();
        $this->assertTrue($teacher->refresh()->isPengawas());
        $this->assertCount(0, $teacher->paketAjar);
        $this->delete('/profile')->assertForbidden();
        $this->expectException(UniqueConstraintViolationException::class);
        User::factory()->create(['role' => 'superadmin']);
    }

    public function test_admin_can_update_teacher_name_email_and_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Guru Lama', 'email' => 'lama@lms.test']);
        $package = Paket::create(['nama' => 'Paket A']);

        $this->actingAs($admin)->patch(route('admin.staff.update', $teacher), [
            'role' => 'guru',
            'name' => 'Guru Baru',
            'email' => 'baru@lms.test',
            'password' => 'sandibaru1234',
            'password_confirmation' => 'sandibaru1234',
            'packages' => [$package->id],
        ])->assertRedirect();

        $teacher->refresh();
        $this->assertSame('Guru Baru', $teacher->name);
        $this->assertSame('baru@lms.test', $teacher->email);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandibaru1234', $teacher->password));
        $this->assertTrue($teacher->paketAjar->contains($package));

        // Admin cannot edit another admin
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.staff.update', $otherAdmin), [
            'role' => 'guru',
            'name' => 'Hack',
        ])->assertForbidden();
    }
}
