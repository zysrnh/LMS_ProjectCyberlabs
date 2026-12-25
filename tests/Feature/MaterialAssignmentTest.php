<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\MaterialSubmission;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_lkpd_and_admin_can_grade_it(): void
    {
        Storage::fake('local');
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $otherClass = Kelas::create(['nama' => 'Kelas 2', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Bahasa Indonesia']);
        $student = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa LKPD', 'kelas_id' => $class->id, 'all_packages_access' => true]);
        $registration = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
        $registration->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
        $material = LearningMaterial::create([
            'kelas_id' => $otherClass->id,
            'mata_pelajaran_id' => $subject->id,
            'title' => 'LKPD Huruf Vokal',
            'chapter' => 'Bab 1',
            'body' => null,
            'files' => [],
            'material_type' => 'lkpd',
            'assignment_instructions' => 'Kerjakan latihan lalu unggah jawaban.',
            'assignment_due_at' => now()->addDay(),
            'assignment_max_score' => 100,
            'published_at' => now(),
        ]);

        $studentSession = [
            'student_pin_id' => $student->id,
            'student_pin_version' => $registration->pinVersion(),
            'siswa_id' => $student->id,
        ];
        $this->withSession($studentSession)->get('/siswa/materi/'.$material->id)->assertOk()->assertSee('Tugas');
        $this->withSession($studentSession)->post('/siswa/materi/'.$material->id.'/kumpulkan', [
            'submission' => UploadedFile::fake()->create('jawaban.pdf', 12, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->withSession($studentSession)->get('/siswa/tugas')->assertOk()->assertSee('LKPD Huruf Vokal')->assertSee('Sudah dikumpulkan');

        $submission = MaterialSubmission::sole();
        Storage::disk('local')->assertExists($submission->file_path);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/materi/'.$material->id.'/pengumpulan')
            ->assertOk()->assertSee('Unduh jawaban');
        $this->actingAs($admin)->patch('/admin/materi/'.$material->id.'/pengumpulan/'.$submission->id, [
            'score' => 88,
            'feedback' => 'Jawaban sudah baik.',
        ])->assertRedirect();

        $this->assertDatabaseHas('material_submissions', [
            'id' => $submission->id,
            'score' => 88,
            'feedback' => 'Jawaban sudah baik.',
            'graded_by' => $admin->id,
        ]);
    }

    public function test_admin_materi_and_penugasan_menus_are_separated(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $subject = MataPelajaran::create(['nama' => 'Matematika']);
        $admin = User::factory()->create(['role' => 'admin']);

        LearningMaterial::create([
            'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id,
            'title' => 'Materi Pecahan',
            'chapter' => 'Bab 1',
            'files' => [],
            'material_type' => 'materi',
            'published_at' => now(),
        ]);

        LearningMaterial::create([
            'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id,
            'title' => 'Tugas Pecahan',
            'chapter' => 'Bab 1',
            'files' => [],
            'material_type' => 'lkpd',
            'assignment_instructions' => 'Kerjakan soal 1-5.',
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.materi.index'))
            ->assertOk()
            ->assertSee('Materi Pecahan')
            ->assertDontSee('Tugas Pecahan')
            ->assertSee(route('admin.penugasan.index'));

        $this->actingAs($admin)->get(route('admin.penugasan.index'))
            ->assertOk()
            ->assertSee('Tugas Pecahan')
            ->assertDontSee('Materi Pecahan');

        $this->actingAs($admin)->get(route('admin.materi.create', ['type' => 'lkpd']))
            ->assertOk()
            ->assertSee('lkpd');
    }
}
