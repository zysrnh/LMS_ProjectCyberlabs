<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\AllPackagesStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllPackagesStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_student_can_log_in_with_email_and_pin(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $this->seed(AllPackagesStudentSeeder::class);

        $this->post('/siswa/masuk', ['name' => 'siswa.semua@lms.test', 'pin' => '123456'])
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_seeded_student_can_switch_active_classes_and_read_their_materials(): void
    {
        $classes = collect(['Paket A', 'Paket B'])->map(function ($name) {
            $package = Paket::create(['nama' => $name, 'is_active' => true]);

            return Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        });
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $material = LearningMaterial::create([
            'kelas_id' => $classes[1]->id, 'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 1', 'title' => 'Materi paket B', 'files' => [], 'published_at' => now(),
        ]);
        $this->seed(AllPackagesStudentSeeder::class);
        $this->seed(AllPackagesStudentSeeder::class);
        $this->assertSame(1, User::where('email', 'siswa.semua@lms.test')->count());
        $this->post('/siswa/masuk', ['name' => 'Siswa Uji Semua Paket', 'pin' => '123456'])->assertRedirect(route('student.dashboard'));
        $this->get(route('student.materials.show', $material))->assertNotFound();
        $this->post(route('student.class.switch'), ['kelas_id' => $classes[1]->id])->assertRedirect(route('student.dashboard'));
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Paket dan kelas belajar');
        $this->get(route('student.materials.show', $material))->assertOk()->assertSee('Materi paket B');
        $this->assertSame($classes[0]->id, User::where('email', 'siswa.semua@lms.test')->firstOrFail()->kelas_id);
    }

    public function test_bulk_delete_requires_admin_and_removes_only_selected_students(): void
    {
        $students = User::factory()->count(3)->create(['role' => 'siswa']);
        $ids = $students->take(2)->pluck('id')->all();
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->delete(route('admin.siswa.destroyMany'), ['students' => $ids])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->delete(route('admin.siswa.destroyMany'), ['students' => $ids])->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $ids[0]]);
        $this->assertDatabaseHas('users', ['id' => $students[2]->id]);
    }
}
