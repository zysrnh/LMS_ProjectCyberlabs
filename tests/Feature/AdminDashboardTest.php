<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_dashboard_and_role_specific_navigation(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'guru']))
            ->get('/admin')->assertOk()
            ->assertSee('Navigasi cepat')
            ->assertSeeInOrder(['Beranda', 'Siswa', 'Ujian', 'Hasil', 'Menu'])
            ->assertSee('Belum ada pengumpulan')
            ->assertDontSee('Pendaftaran siswa')
            ->assertDontSee(route('admin.paket.index'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin')->assertOk()
            ->assertSee('Pendaftaran siswa')
            ->assertSee(route('admin.paket.index'));
    }

    public function test_dashboard_groups_by_local_hour_and_filters_activity_independently(): void
    {
        $package = Paket::create(['nama' => 'Paket C']);
        $class = Kelas::create(['nama' => 'Kelas 10', 'paket_id' => $package->id]);
        $exam = Ujian::create([
            'kelas_id' => $class->id, 'paket_id' => $package->id, 'durasi_menit' => 60,
            'mata_pelajaran_id' => MataPelajaran::create(['nama' => 'Fisika'])->id,
        ]);
        foreach (['selesai' => '16:59', 'menunggu_penilaian' => '17:00'] as $status => $hour) {
            $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id, 'name' => 'Siswa '.$status]);
            Attempt::create([
                'user_id' => $student->id, 'ujian_id' => $exam->id, 'status' => $status,
                'submitted_at' => '2026-12-18 '.$hour.':00',
            ]);
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin?menunggu=1')->assertOk()
            ->assertViewHas('hours', fn ($hours) => $hours[0] === 1 && array_sum($hours) === 1)
            ->assertViewHas('groups', fn ($groups) => $groups->first()['count'] === 2)
            ->assertSee('Siswa menunggu_penilaian')->assertDontSee('Siswa selesai')->assertSee('50%');
        $this->get('/admin?tanggal=2026-12-18&cari=selesai')->assertOk()
            ->assertViewHas('hours', fn ($hours) => $hours[23] === 1 && array_sum($hours) === 1)
            ->assertSee('Siswa selesai')->assertDontSee('Siswa menunggu_penilaian');

        foreach (range(1, 6) as $index) {
            $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id, 'name' => 'Siswa baru '.$index]);
            Attempt::create([
                'user_id' => $student->id, 'ujian_id' => $exam->id, 'status' => 'menunggu_penilaian',
                'submitted_at' => '2026-12-19 10:00:00',
            ]);
        }
        $this->get('/admin?page=2&menunggu=1&cari=Siswa', ['X-Dashboard-Activity' => '1'])
            ->assertOk()->assertViewIs('admin.activity')
            ->assertSee('Siswa menunggu_penilaian')->assertDontSee('Siswa selesai')
            ->assertSee('title="Menunggu penilaian"', false)->assertSee('7–7 dari 7 data')
            ->assertDontSee('Navigasi cepat')->assertDontSee('Distribusi siswa');
    }
}
