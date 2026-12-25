<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\PointTransaction;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class MaterialRichEditorTest extends TestCase
{
    use RefreshDatabase;

    private function seedClassAndSubject(): array
    {
        $paket = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'Kelas 8', 'paket_id' => $paket->id]);
        $otherKelas = Kelas::create(['nama' => 'Kelas 9', 'paket_id' => $paket->id]);
        $subject = MataPelajaran::firstOrCreate(['nama' => 'IPA']);

        return compact('paket', 'kelas', 'otherKelas', 'subject');
    }

    private function loginStudent(Kelas $kelas, string $name = 'Siswa Editor'): User
    {
        $student = User::factory()->create(['role' => 'siswa', 'name' => $name, 'kelas_id' => $kelas->id]);
        $reg = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $kelas->id, 'profile' => []]);
        $reg->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
        $this->post('/siswa/masuk', ['name' => $student->name, 'pin' => '123456'])->assertRedirect(route('student.dashboard'));

        return $student;
    }

    public function test_rich_editor_sanitizes_html_saves_multi_subbab_and_awards_points_without_pdf(): void
    {
        ['paket' => $paket, 'kelas' => $kelas, 'subject' => $subject] = $this->seedClassAndSubject();
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($paket->id);

        $rawHtml = '<h1>Subbab 1: Energi</h1><p>Teks <strong>penting</strong>.</p>'
            .'<table class="csbi-table"><tbody><tr><th>Nama</th><th>Nilai</th></tr><tr><td>Kinetik</td><td>100</td></tr></tbody></table>'
            .'<div class="csbi-callout csbi-callout-info"><p>Catatan rumus</p></div>'
            .'<script>alert("xss")</script><p onclick="evil()">Aman <a href="javascript:alert(1)">Link</a></p>';

        $this->actingAs($teacher)->post('/admin/materi', [
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 2',
            'subchapter' => '2.1 - 2.3',
            'title' => 'Modul Energi Lengkap',
            'material_type' => 'materi',
            'body' => $rawHtml,
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::sole();
        $this->assertStringContainsString('<h1>Subbab 1: Energi</h1>', $material->body);
        $this->assertStringContainsString('<table class="csbi-table">', $material->body);
        $this->assertStringNotContainsString('<script>', $material->body);
        $this->assertStringNotContainsString('onclick', $material->body);
        $this->assertStringNotContainsString('javascript:', $material->body);

        // Admin preview & catalog excerpt are clean HTML-free text
        $this->get('/admin/materi')->assertOk()->assertSee('Subbab 1: Energi')->assertDontSee('<h1>', false);
        $this->get('/admin/materi/'.$material->id)->assertOk()->assertSee('Subbab 1: Energi', false)->assertSee('csbi-table-wrap', false);

        // Student reads & completes Word-editor-only material without any PDF and gets +10 points
        $student = $this->loginStudent($kelas);
        $this->get('/siswa/materi/'.$material->id)
            ->assertOk()
            ->assertSee('Subbab 1: Energi')
            ->assertSee('data-unread-pdfs="[]"', false)
            ->assertSee('Tandai selesai');

        $this->post('/siswa/materi/'.$material->id.'/selesai')
            ->assertRedirect(route('student.materials'));

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $student->id,
            'activity_type' => 'material_read',
            'source_id' => $material->id,
            'points' => 10,
        ]);
        $this->assertSame(10, (int) PointTransaction::where('user_id', $student->id)->sum('points'));
    }

    public function test_empty_editor_markup_without_pdf_or_video_fails_validation(): void
    {
        ['paket' => $paket, 'kelas' => $kelas, 'subject' => $subject] = $this->seedClassAndSubject();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/admin/materi', [
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 1',
            'title' => 'Materi Kosong',
            'material_type' => 'materi',
            'body' => '<p><br></p><div>   </div>',
            'status' => 'draft',
        ])->assertSessionHasErrors('body');

        $this->assertDatabaseCount('learning_materials', 0);
    }

    public function test_editor_image_upload_serving_access_control_and_cleanup(): void
    {
        Storage::fake('local');
        ['paket' => $paket, 'kelas' => $kelas, 'otherKelas' => $otherKelas, 'subject' => $subject] = $this->seedClassAndSubject();
        $admin = User::factory()->create(['role' => 'admin']);

        $uploadRes = $this->actingAs($admin)->postJson('/admin/materi/editor-gambar', [
            'image' => UploadedFile::fake()->image('diagram.png', 200, 120),
        ])->assertOk();

        $adminUrl = $uploadRes->json('url');
        $fileName = basename($adminUrl);
        Storage::disk('local')->assertExists('materi/editor-images/'.$fileName);
        $this->get($adminUrl)->assertOk();

        $this->post('/admin/materi', [
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 3',
            'title' => 'Materi Bergambar',
            'material_type' => 'materi',
            'body' => '<p>Lihat gambar:</p><p><img src="'.$adminUrl.'" class="csbi-editor-img"></p>',
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::sole();
        $studentUrl = '/siswa/materi/editor-gambar/'.$fileName;

        // Wrong-class student cannot fetch the image
        $this->loginStudent($otherKelas, 'Siswa Kelas Lain');
        $this->get($studentUrl)->assertNotFound();

        // Enrolled student sees rewritten student image URL and can fetch it
        $this->loginStudent($kelas, 'Siswa Kelas 8');
        $this->get('/siswa/materi/'.$material->id)->assertOk()->assertSee($studentUrl, false);
        $this->get($studentUrl)->assertOk();

        // Deleting material cleans up orphaned image
        $this->actingAs($admin)->delete('/admin/materi/'.$material->id)->assertRedirect('/admin/materi');
        Storage::disk('local')->assertMissing('materi/editor-images/'.$fileName);
    }

    public function test_import_docx_to_editor_returns_structured_html_without_libreoffice(): void
    {
        $this->seedClassAndSubject();
        $admin = User::factory()->create(['role' => 'admin']);

        $docxPath = tempnam(sys_get_temp_dir(), 'csbi_docx_').'.docx';
        $zip = new ZipArchive;
        $zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'
            .'<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>Bab 1 Pengantar</w:t></w:r></w:p>'
            .'<w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Teks tebal</w:t></w:r><w:r><w:t> biasa.</w:t></w:r></w:p>'
            .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Kolom A</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            .'</w:body></w:document>');
        $zip->close();

        try {
            $file = new UploadedFile($docxPath, 'modul.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
            $response = $this->actingAs($admin)
                ->postJson('/admin/materi/editor-impor-word', ['document' => $file])
                ->assertOk();

            $html = $response->json('html');
            $this->assertStringContainsString('<h1>Bab 1 Pengantar</h1>', $html);
            $this->assertStringContainsString('<strong>Teks tebal</strong>', $html);
            $this->assertStringContainsString('<table class="csbi-table">', $html);
        } finally {
            @unlink($docxPath);
        }
    }

    public function test_pdf_only_upload_still_works_tracks_pages_and_awards_points(): void
    {
        Storage::fake('local');
        ['paket' => $paket, 'kelas' => $kelas, 'subject' => $subject] = $this->seedClassAndSubject();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/materi', [
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 4',
            'title' => 'Modul PDF Saja',
            'material_type' => 'materi',
            'body' => '<p><br></p>',
            'uploads' => [UploadedFile::fake()->create('modul-bab4.pdf', 50, 'application/pdf')],
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::sole();
        $this->assertNull($material->body);
        $fileId = array_key_first($material->files);

        $student = $this->loginStudent($kelas, 'Siswa PDF');
        $this->get('/siswa/materi/'.$material->id)->assertOk()->assertSee('Baca PDF')->assertSee('modul-bab4.pdf');
        $this->postJson('/siswa/materi/'.$material->id.'/halaman', ['file_id' => $fileId, 'page' => 1, 'pages' => 2])->assertOk();
        $this->postJson('/siswa/materi/'.$material->id.'/halaman', ['file_id' => $fileId, 'page' => 2, 'pages' => 2])->assertOk();
        $this->post('/siswa/materi/'.$material->id.'/selesai')->assertRedirect(route('student.materials'));

        $this->assertSame(10, (int) PointTransaction::where('user_id', $student->id)->sum('points'));
    }
}
