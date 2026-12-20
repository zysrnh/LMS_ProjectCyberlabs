<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_is_private_and_completion_tracks_saved_registration_fields(): void
    {
        $class = Kelas::create(['nama' => 'Kelas 9', 'paket_id' => Paket::create(['nama' => 'Paket B'])->id]);
        $user = User::factory()->create(['name' => 'Nadia Putri', 'role' => 'siswa', 'kelas_id' => $class->id]);
        $profile = ['phone' => '081234567890', 'birth_date' => '2010-04-02', 'gender' => 'Perempuan',
            'address' => 'Bandung', 'notification_email' => 'wali@example.test'];
        $entry = StudentRegistration::create(['name' => $user->name, 'kelas_id' => $class->id, 'profile' => $profile]);
        $entry->forceFill(['student_id' => $user->id, 'pin_hash' => bcrypt('012345')])->save();

        Storage::fake('local');
        $this->get('/siswa/profil/foto')->assertNotFound();
        $this->get('/siswa/profil')->assertRedirect(route('student.login'));
        $this->withSession(['siswa_id' => $user->id])->patch('/siswa/profil', $profile)->assertRedirect(route('student.login'));
        $this->post('/siswa/masuk', ['name' => $user->name, 'pin' => '012345'])->assertRedirect(route('student.dashboard'));
        $this->get('/siswa/dashboard')->assertOk()->assertDontSee('dashboard-siswa.webp')->assertSee('6/8')->assertSee('Lengkapi profil kamu, yuk!');
        $this->get('/siswa/profil')->assertOk()->assertSee('wali@example.test')->assertSee('081234567890');
        $this->patch('/siswa/profil', ['photo' => UploadedFile::fake()->create('bad.txt', 10)] + $profile)->assertSessionHasErrors('photo');
        $this->patch('/siswa/profil', ['photo' => UploadedFile::fake()->image('face.png')] + $profile)->assertSessionHasNoErrors();
        $first = $entry->refresh()->profile['photo_path'];
        Storage::disk('local')->assertExists($first);
        $this->get('/siswa/profil/foto')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/siswa/dashboard')->assertSee(route('student.photo'))->assertDontSee('Belum diisi');
        $this->patch('/siswa/profil', ['photo' => UploadedFile::fake()->image('next.jpg')] + $profile)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);
        $second = $entry->refresh()->profile['photo_path'];
        $this->patch('/siswa/profil', ['remove_photo' => 1] + $profile)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
        $this->get('/siswa/profil/foto')->assertNotFound();
        $this->patch('/siswa/profil', ['phone' => 'abc', 'birth_date' => '2099-01-01'] + $profile)
            ->assertSessionHasErrors(['phone', 'birth_date']);
        $this->patch('/siswa/profil', ['nickname' => 'Didi', 'birth_place' => 'Cimahi', 'name' => 'Changed',
            'phone' => '081111111111', 'notification_email' => 'other@example.test', 'kelas_id' => 900] + $profile)
            ->assertRedirect(route('student.profile'));
        $this->get('/siswa/profil')->assertSee('csbi-toast')->assertSee('Tutup notifikasi')->assertSee('Profilmu sudah tersimpan.')->assertSee('8/8');
        $this->get('/siswa/dashboard')->assertDontSee('csbi-toast')->assertSee('Halo, Didi!')->assertDontSee('8/8')->assertDontSee('Lengkapi profil kamu');
        $this->assertSame('wali@example.test', $entry->refresh()->notificationEmail());
        $this->assertSame('081111111111', $entry->profile['phone']);
        $this->assertSame($user->name, $entry->name);
        $this->assertSame($class->id, $entry->kelas_id);
        $this->assertStringNotContainsString('Cimahi', $entry->getRawOriginal('profile'));
        $this->patch('/siswa/profil', ['nickname' => null, 'birth_place' => 'Cimahi'] + $profile);
        $this->get('/siswa/dashboard')->assertSee('7/8')->assertSee('Halo, Nadia!');
    }
}
