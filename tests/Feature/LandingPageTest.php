<?php

namespace Tests\Feature;

use App\Models\Paket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_find_the_learning_portal_and_exam_entry_points(): void
    {
        config(['services.lms.url' => 'https://lms.example.test/']);

        $page = $this->get('/')
            ->assertOk()
            ->assertViewIs('landing')
            ->assertSeeInOrder(['Portal siswa', 'Guru, admin, dan pengawas', 'Daftar siswa baru'])
            ->assertDontSee('Guru dan admin ujian')
            ->assertSee(route('student.login'))
            ->assertSee('https://lms.example.test/#course')
            ->assertSee(route('register'))
            ->assertSee(route('login'))
            ->assertSee(route('ujian.identitas'));

        $menu = str($page->getContent())->between('id="login-options"', '</header>');
        $this->assertStringContainsString('Portal siswa', (string) $menu);
        $this->assertStringNotContainsString('Ikuti ujian', (string) $menu);

        foreach (['Paket A', 'Paket B', 'Paket C'] as $name) {
            $page->assertSee(route('ujian.identitas', ['paket' => $name]));
        }
    }

    public function test_exam_entry_preselects_only_an_active_program(): void
    {
        $active = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        Paket::create(['nama' => 'Paket C', 'is_active' => false]);

        $this->get('/ujian/identitas?paket=Paket%20B')
            ->assertOk()
            ->assertSee('paketId: "'.$active->id.'"', false)
            ->assertSee(route('ujian.identitas.simpan'));

        $this->get('/ujian/identitas?paket=Paket%20C')
            ->assertOk()
            ->assertSee('paketId: ""', false)
            ->assertDontSee('Paket C');
    }
}
