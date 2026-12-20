<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\User;
use App\Services\WordMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningMaterialTest extends TestCase
{
    use RefreshDatabase;

    private function lesson(string $package): array
    {
        $group = Paket::create(['nama' => $package, 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 7', 'paket_id' => $group->id]);
        $subject = MataPelajaran::firstOrCreate(['nama' => 'Matematika']);

        return ['paket_id' => $group->id, 'kelas_id' => $class->id, 'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 1 – Statistika', 'subchapter' => 'Penyajian data', 'title' => 'Diagram batang', 'body' => 'Penjelasan', 'status' => 'draft'];
    }

    public function test_import_and_save_material_quiz(): void
    {
        $data = $this->lesson('Paket A');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $file = new UploadedFile(public_path('kuis-materi.docx'), 'kuis.docx', null, null, true);
        $rows = $this->post('/admin/materi/impor-kuis', ['document' => $file], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonCount(6)->json();
        $this->post('/admin/materi', $data + ['quiz' => json_encode($rows)])->assertSessionHasNoErrors();
        $this->assertSame('C', LearningMaterial::sole()->quiz[0]['key']);
        $rows[0]['key'] = '';
        $this->post('/admin/materi', $data + ['quiz' => json_encode($rows)])->assertSessionHasErrors('quiz');
    }

    public function test_admin_and_assigned_teacher_can_manage_material(): void
    {
        Storage::fake('local');
        $data = $this->lesson('Paket B');
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($data['paket_id']);
        $this->actingAs($teacher)->get('/admin/materi/create')->assertOk()->assertSee('Pilih lampiran');
        $this->post('/admin/materi', $data + ['youtube' => 'https://youtu.be/abcdefghijk', 'uploads' => [UploadedFile::fake()->create('materi.pdf', 30, 'application/pdf')]])->assertSessionHasNoErrors();
        $item = LearningMaterial::sole();
        $this->assertNull($item->published_at);
        $url = '/admin/materi/'.$item->id;
        $id = array_key_first($item->files);
        $path = $item->files[$id]['path'];
        $this->get('/admin/materi')->assertOk()->assertSee('Diagram batang');
        $this->get($url)->assertOk()->assertSee('youtube-nocookie.com/embed/abcdefghijk');
        $this->get($url.'/file/'.$id)->assertOk();
        $this->get($url.'/edit')->assertOk()->assertSee('materi.pdf')->assertSee('Pratinjau')->assertSee('data-stored', false);
        $this->put($url, ['status' => 'published'] + $data)->assertRedirect($url);
        $this->assertNotNull($item->refresh()->published_at);
        $this->get('/admin/materi?status=draft')->assertDontSee('Diagram batang');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put($url, $data + ['remove' => [$id]])->assertRedirect($url);
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($item->refresh()->published_at);
        $this->delete($url)->assertRedirect('/admin/materi');
        $this->assertDatabaseCount('learning_materials', 0);
    }

    public function test_material_access_follows_package_and_role(): void
    {
        $a = $this->lesson('Paket A');
        $b = $this->lesson('Paket B');
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))->post('/admin/materi', $b)->assertSessionHasNoErrors();
        $url = '/admin/materi/'.LearningMaterial::sole()->id;
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($a['paket_id']);
        $this->actingAs($teacher)->get('/admin/materi')->assertOk()->assertDontSee('Diagram batang');
        $this->post('/admin/materi', $b)->assertForbidden();
        $this->get($url)->assertNotFound();
        $this->get($url.'/file/test')->assertNotFound();
        $this->put($url, $a)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'pengawas']))->get($url)->assertOk()->assertDontSee('Edit materi');
        $this->get($url.'/edit')->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'siswa']))->get('/admin/materi')->assertForbidden();
    }

    public function test_cover_can_be_replaced_and_removed_without_changing_attachments(): void
    {
        Storage::fake('local');
        $data = $this->lesson('Paket B');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/materi', $data + ['cover' => UploadedFile::fake()->create('bad.txt', 2)])->assertSessionHasErrors('cover');
        $this->post('/admin/materi', $data + ['cover' => UploadedFile::fake()->image('cover.png')])->assertSessionHasNoErrors();
        $item = LearningMaterial::sole();
        $url = '/admin/materi/'.$item->id;
        $old = $item->cover['path'];
        $this->get($url.'/file/cover')->assertOk();
        $this->put($url, $data + ['cover' => UploadedFile::fake()->image('new.jpg')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($old);
        $new = $item->refresh()->cover['path'];
        Storage::disk('local')->assertExists($new);
        $this->put($url, $data + ['remove_cover' => 1])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($new);
        $this->get($url.'/file/cover')->assertNotFound();
        $this->assertNull($item->refresh()->cover);
    }

    public function test_word_upload_creates_a_readable_pdf_and_keeps_the_original(): void
    {
        Storage::fake('local');
        $data = $this->lesson('Paket C');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $converter = $this->partialMock(WordMaterial::class);
        $converter->shouldReceive('convert')->once()->andReturnUsing(function (array $file): array {
            Storage::disk('local')->put('materi/read.pdf', '%PDF-1.7');

            return ['name' => 'materi.pdf', 'type' => 'application/pdf', 'path' => 'materi/read.pdf', 'original' => $file];
        });
        $word = UploadedFile::fake()->create('materi.docx', 15, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->post('/admin/materi', $data + ['uploads' => [$word]])->assertSessionHasNoErrors();
        $item = LearningMaterial::sole();
        $id = array_key_first($item->files);
        $file = $item->files[$id];
        $url = '/admin/materi/'.$item->id;
        $this->get($url)->assertOk()->assertSee('Baca PDF')->assertSee('Unduh Word asli')->assertDontSee('Selesaikan materi');
        $this->get($url.'/file/'.$id)->assertHeader('content-type', 'application/pdf');
        $this->get($url.'/file/'.$id.'?original=1')->assertDownload('materi.docx');
        $this->delete($url)->assertRedirect();
        Storage::disk('local')->assertMissing([$file['path'], $file['original']['path']]);
    }

    public function test_rejects_invalid_or_empty_material(): void
    {
        $a = $this->lesson('Paket A');
        $c = $this->lesson('Paket C');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/materi', ['paket_id' => $c['paket_id']] + $a)->assertSessionHasErrors('kelas_id');
        $this->post('/admin/materi', ['body' => ''] + $a)->assertSessionHasErrors('body');
        $this->post('/admin/materi', ['youtube' => 'https://example.org/watch?v=abcdefghijk'] + $a)->assertSessionHasErrors('youtube');
        $this->post('/admin/materi', $this->lesson('Paket D'))->assertSessionHasErrors('kelas_id');
        $this->post('/admin/materi', ['uploads' => [UploadedFile::fake()->create('file.exe', 20, 'application/pdf')]] + $a)->assertSessionHasErrors('uploads.0');
        $this->assertDatabaseCount('learning_materials', 0);
    }
}
