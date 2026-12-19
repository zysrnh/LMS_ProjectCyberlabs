<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use ZipArchive;

class SiswaTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_the_student_template_from_the_student_list(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.siswa.index'))->assertOk()->assertSee(route('admin.siswa.template'));

        $response = $this->get(route('admin.siswa.template'))
            ->assertOk()
            ->assertDownload('Template-Siswa-CSBI.xlsx');

        $file = $response->getFile()->getPathname();
        $sheet = IOFactory::load($file)->getSheetByName('Siswa');
        $this->assertSame([['Nama lengkap', 'Paket', 'Kelas']], $sheet->rangeToArray('A1:C1'));

        // PhpSpreadsheet skips the namespace-prefixed validation rules in this workbook.
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($file));
        $xml = simplexml_load_string($archive->getFromName('xl/worksheets/sheet1.xml'));
        $archive->close();
        $xml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach (['B2:B101' => 'Paket A', 'C2:C101' => 'Kelas 1'] as $range => $item) {
            $list = $xml->xpath("//s:dataValidation[@type='list' and @sqref='{$range}']/s:formula1");
            $this->assertCount(1, $list);
            $this->assertContains($item, explode(',', trim((string) $list[0], '"')));
        }
    }

    public function test_guests_and_teachers_cannot_download_the_template(): void
    {
        $this->get(route('admin.siswa.template'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->get(route('admin.siswa.index'))->assertOk()->assertDontSee(route('admin.siswa.template'));
        $this->get(route('admin.siswa.template'))->assertForbidden();
    }
}
