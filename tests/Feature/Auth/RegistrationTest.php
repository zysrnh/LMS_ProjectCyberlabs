<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationCode;
use App\Models\Kelas;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function application(): array
    {
        Mail::fake();
        $paket = Paket::create(['nama' => 'Paket B', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'Kelas 7', 'paket_id' => $paket->id]);

        return [
            'name' => 'Siswa Contoh',
            'email' => 'siswa@example.test',
            'phone' => '081234567890',
            'birth_date' => '2005-03-02',
            'address' => 'Bandung',
            'gender' => 'Perempuan',
            'paket_id' => $paket->id,
            'kelas_id' => $kelas->id,
        ];
    }

    public function test_registration_requires_email_verification_and_admin_approval(): void
    {
        $data = $this->application();
        $this->get('/register')->assertOk()->assertSee('Paket B');
        $this->post('/register', $data)->assertRedirect('/register');
        Mail::assertSent(RegistrationCode::class, fn ($mail) => $mail->hasTo($data['email']));
        $mail = Mail::sent(RegistrationCode::class)->first();
        $mail->assertSeeInHtml($mail->code);
        $this->get('/register')->assertOk()->assertSee('Verifikasi email');
        $this->post('/register/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('student_registrations', 0);
        $this->post('/register/verify', ['code' => $mail->code])->assertSessionHas('submitted');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $entry = StudentRegistration::sole();
        $this->assertSame('Bandung', $entry->profile['address']);
        $this->assertStringNotContainsString('Bandung', $entry->getRawOriginal('profile'));
        $this->post('/register/verify', ['code' => $mail->code])->assertSessionHasErrors('code');
        $this->post('/ujian/identitas', $data)->assertSessionHasErrors('name');

        $url = route('admin.siswa.approve', $entry);
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->get('/admin/siswa')->assertOk()->assertDontSee($data['email']);
        $this->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/siswa')->assertOk()->assertSee($data['email']);
        $this->post($url)->assertRedirect(route('admin.siswa.index'));
        $student = User::where('email', $data['email'])->sole();
        $this->assertTrue($student->isSiswa());
        $this->assertNotNull($student->email_verified_at);
        $this->assertSame($student->id, $entry->refresh()->student_id);
        $this->post($url)->assertConflict();
        $this->post('/ujian/identitas', $data)->assertSessionHas('siswa_id', $student->id);
    }

    public function test_code_expires_and_resending_is_limited(): void
    {
        $this->post('/register', $this->application());
        $first = Mail::sent(RegistrationCode::class)->first();
        $this->post('/register/resend')->assertSessionHasErrors('email');
        Mail::assertSentCount(1);
        $this->travel(11)->minutes();
        $this->post('/register/verify', ['code' => $first->code])->assertSessionHasErrors('code');
        $this->post('/register/resend')->assertRedirect('/register');
        Mail::assertSentCount(2);
        $this->assertDatabaseCount('student_registrations', 0);
    }

    public function test_five_incorrect_attempts_invalidate_the_code(): void
    {
        $this->post('/register', $this->application());
        $mail = Mail::sent(RegistrationCode::class)->first();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/register/verify', ['code' => $mail->code])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('student_registrations', 0);
    }

    public function test_registration_rejects_mismatched_class_before_sending_email(): void
    {
        $data = $this->application();
        $data['paket_id'] = Paket::create(['nama' => 'Paket C', 'is_active' => true])->id;
        $this->post('/register', $data)->assertSessionHasErrors('kelas_id');
        Mail::assertNothingSent();
    }
}
