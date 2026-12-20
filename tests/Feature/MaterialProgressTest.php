<?php

namespace Tests\Feature;

use App\Models\ExamAccess;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MaterialProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_opened_pages_count_and_progress_is_scoped(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Storage::disk('local')->put('sample.pdf', 'example');
        $group = Paket::create(['nama' => 'Paket A']);
        $class = Kelas::create(['nama' => 'Kelas 2', 'paket_id' => $group->id]);
        $other = Kelas::create(['nama' => 'Kelas 3', 'paket_id' => $group->id]);
        $student = User::factory()->create(['role' => 'siswa', 'name' => 'Nadia Putri', 'kelas_id' => $class->id]);
        User::factory()->create(['role' => 'siswa', 'name' => 'Indah', 'kelas_id' => $class->id]);
        $entry = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
        $entry->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
        $file = (string) Str::uuid();
        $lesson = LearningMaterial::create(['title' => 'Diagram batang', 'chapter' => 'Bab 1', 'subchapter' => 'Penyajian data', 'kelas_id' => $class->id,
            'mata_pelajaran_id' => MataPelajaran::create(['nama' => 'Matematika'])->id,
            'files' => [$file => ['type' => 'application/pdf', 'name' => 'Diagram.pdf', 'path' => 'sample.pdf']], 'published_at' => now()]);
        $url = '/siswa/materi/'.$lesson->id;
        $this->withSession(['siswa_id' => $student->id])->get($url)->assertRedirect(route('student.login'));
        $this->post('/siswa/masuk', ['name' => $student->name, 'pin' => '123456'])->assertRedirect(route('student.dashboard'));
        ExamAccess::setOpen(false);
        $this->get('/siswa/dashboard')->assertOk()->assertSee('Diagram batang');
        $this->get('/siswa/materi')->assertOk()->assertSee('Belum dibuka');
        $this->post($url.'/selesai')->assertNotFound();
        $this->get($url)->assertOk()->assertSee('Baca PDF')->assertSee('Selesaikan materi');
        $this->get($url.'/file/'.$file)->assertOk();
        $lesson->quiz = app(\App\Services\MaterialQuiz::class)->import(public_path('kuis-materi.docx'));
        $lesson->save();
        $this->get($url)->assertOk()->assertSee('Selesaikan materi dulu')->assertDontSee('Kirim jawaban kuis');
        $answers = ['C', 'Tiga kali empat', 'A', 'Bentuk persegi'];
        foreach (array_filter($lesson->quiz, fn ($question) => $question['type'] === 'PASANG') as $question) {
            $answers[] = hash('sha256', $question['parts'][1]['image']);
        }
        $this->post($url.'/kuis', ['version' => $lesson->quizVersion(), 'answers' => $answers])->assertForbidden();
        $this->travel(15)->seconds();
        $this->postJson($url.'/waktu', ['seconds' => 15])->assertNoContent();
        $this->postJson($url.'/waktu', ['seconds' => 15])->assertNoContent();
        $this->postJson($url.'/waktu', ['seconds' => 300])->assertUnprocessable();
        $this->travel(2)->minutes();
        foreach ([[1, 1], [2, 2], [2, 2], [8, 3]] as [$page,$visited]) {
            $this->postJson($url.'/halaman', ['file_id' => $file, 'page' => $page, 'pages' => 10])->assertOk()->assertJson(['visited' => $visited]);
        }
        $this->postJson($url.'/halaman', ['file_id' => $file, 'page' => 11, 'pages' => 10])->assertUnprocessable();
        $this->get($url)->assertSee('data-start="8"', false);
        $this->get('/siswa/dashboard')->assertSee('Terakhir di halaman 8')->assertSee('30% halaman dibuka')->assertSee('0 dari 1 selesai');
        $this->post($url.'/selesai')->assertRedirect($url.'#materi-baca');
        $this->assertNull($lesson->progress()->first()->completed_at);
        foreach ([3, 4, 5, 6, 7, 9, 10] as $page) {
            $this->postJson($url.'/halaman', ['file_id' => $file, 'page' => $page, 'pages' => 10])->assertOk();
        }
        $this->post($url.'/selesai', ['seconds' => 10])->assertRedirect($url.'#kuis');
        $this->get($url)->assertSee('Kirim jawaban kuis');
        $this->post($url.'/kuis', ['version' => $lesson->quizVersion(), 'answers' => $answers])->assertSessionHasNoErrors();
        $this->assertSame(4, $lesson->progress()->first()->quiz_result['correct']);
        $this->travel(1)->minutes();
        $this->postJson($url.'/waktu', ['seconds' => 10])->assertNoContent();
        $this->post($url.'/selesai')->assertRedirect($url.'#kuis');
        $this->assertSame(25, $lesson->progress()->first()->active_seconds);
        $this->get($url)->assertDontSee('Selesaikan materi')->assertSee('Materi selesai');
        $this->get('/siswa/dashboard')->assertSee('1 dari 1 selesai');
        $teacher = User::factory()->create(['role' => 'guru']);
        Storage::disk('local')->put('student-photos/nadia.jpg', 'photo');
        $entry->update(['profile' => ['photo_path' => 'student-photos/nadia.jpg']]);
        $photo = route('admin.siswa.photo', $student);
        $this->actingAs($teacher)->get('/admin')->assertOk()->assertDontSee('Diagram batang');
        $this->get($photo)->assertNotFound();
        $this->get('/admin/materi')->assertViewHas('progress', fn ($stats) => (int) $stats->readers === 0);
        $teacher->paketAjar()->attach($group->id);
        $this->get($photo)->assertOk()->assertStreamedContent('photo');
        $this->get('/admin')->assertSee($photo);
        $this->get('/admin/materi/'.$lesson->id)->assertSee($photo);
        $this->get('/admin/materi')->assertViewHas('progress', fn ($stats) => (int) $stats->readers === 1 && (int) $stats->finished === 1);
        $this->get('/admin')->assertOk()->assertSee('10/10 halaman dibuka')->assertSee('100%')->assertSee('Belum dibuka')->assertSee('1 menandai selesai');
        $this->get('/admin/materi/'.$lesson->id)->assertOk()->assertSee('1, 2, 3, 4, 5, 6, 7, 8, 9, 10')->assertSee('2 menit 15 detik')->assertSee('25 detik');
        $lesson->update(['quiz_access' => 'teacher']);
        $this->get($url)->assertSee('Menunggu guru membuka kuis')->assertDontSee('Kirim jawaban kuis');
        $this->post($url.'/kuis', ['version' => $lesson->quizVersion(), 'answers' => $answers])->assertForbidden();
        $this->patch('/admin/materi/'.$lesson->id.'/buka-kuis', ['action' => 'open'])->assertRedirect();
        $this->get($url)->assertSee('Kirim jawaban kuis');
        $progress = $lesson->progress()->first();
        $completedAt = $progress->completed_at;
        $progress->update(['completed_at' => null]);
        $this->get($url)->assertSee('Kirim jawaban kuis');
        $this->post($url.'/kuis', ['version' => $lesson->quizVersion(), 'answers' => $answers])->assertSessionHasNoErrors();
        $progress->update(['completed_at' => $completedAt]);
        $this->patch('/admin/materi/'.$lesson->id.'/buka-kuis', ['action' => 'close'])->assertRedirect();
        $this->get($url)->assertSee('Menunggu guru membuka kuis');
        $lesson->update(['kelas_id' => $other->id]);
        $this->get($url)->assertNotFound();
        $this->get($url.'/file/'.$file)->assertNotFound();
        $lesson->update(['kelas_id' => $class->id, 'published_at' => null]);
        $this->get($url)->assertNotFound();
        $this->get('/siswa/materi')->assertDontSee('Diagram batang');
    }
}
