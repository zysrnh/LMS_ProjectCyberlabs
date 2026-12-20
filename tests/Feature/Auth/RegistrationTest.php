<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationStatus;
use App\Mail\StudentPinReset;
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

    public function test_email_is_required_and_only_admin_approval_issues_a_code(): void
    {
        $data = $this->application();
        $this->get('/register')->assertOk()->assertSee('name="email"', false)->assertSee('birth_date-trigger')->assertSee('kelas_id-trigger');
        $this->post('/register', ['email' => ''] + $data)->assertSessionHasErrors('email');
        Mail::assertNothingSent();
        $this->post('/register', $data)->assertSessionHas('submitted');
        $this->get('/register')->assertSee('Menunggu persetujuan admin');
        $this->post('/register', $data)->assertSessionHas('submitted');
        $entry = StudentRegistration::sole();
        $this->assertNull($entry->email_verified_at);
        $this->assertStringNotContainsString('Bandung', $entry->getRawOriginal('profile'));
        $this->post('/ujian/identitas', $data)->assertSessionHasErrors('name');
        $this->post('/siswa/kirim-ulang', $data)->assertSessionHasErrors('name');
        Mail::assertSentCount(1);
        Mail::assertSent(RegistrationStatus::class, fn ($mail) => ! $mail->approved && $mail->code === null);
        $url = route('admin.siswa.approve', $entry);
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->get('/admin/siswa')->assertOk()->assertDontSee($data['email']);
        $this->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/siswa?bagian=persetujuan')->assertOk()->assertSee($data['email']);
        $this->post($url)->assertRedirect(route('admin.siswa.index', ['bagian' => 'persetujuan']));
        $this->post($url)->assertConflict();
        Mail::assertSentCount(2);
        $mail = Mail::sent(RegistrationStatus::class)->last();
        $this->assertTrue($mail->approved && $mail->hasTo($data['email']));
        $mail->assertSeeInHtml($mail->code);
        $this->assertNotSame($mail->code, $entry->refresh()->activation_hash);
    }

    private function approved(): array
    {
        $data = $this->application();
        $this->post('/register', $data);
        $entry = StudentRegistration::sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.siswa.approve', $entry))->assertRedirect(route('admin.siswa.index', ['bagian' => 'persetujuan']));
        auth()->logout();

        return [$entry->refresh(), ['activation_code' => Mail::sent(RegistrationStatus::class)->last()->code] + $data];
    }

    public function test_student_activates_once_then_logs_in_by_name_and_pin(): void
    {
        [$entry, $data] = $this->approved();
        $login = ['name' => 'siswa  contoh', 'pin' => '012345'];
        $this->get('/siswa/masuk')->assertOk()->assertSee('Pertama kali masuk?')->assertDontSee('Kirim ulang')->assertDontSee(route('student.resend'));
        $this->get('/siswa/aktivasi')->assertOk()->assertSee(route('student.resend'))->assertSee('Minta bantuan admin');
        $this->post('/ujian/identitas', $data)->assertRedirect(route('student.activate'))->assertSessionMissing('siswa_id');
        $this->post('/siswa/pin', $login)->assertRedirect(route('student.activate'));
        $this->assertMatchesRegularExpression('/^[0-9]{12}$/', $data['activation_code']);
        $this->post('/siswa/aktivasi', ['activation_code' => '000000000000'])->assertSessionHasErrors('activation_code')->assertSessionMissing('_old_input.activation_code');
        $this->post('/siswa/aktivasi', ['activation_code' => $data['activation_code']])->assertRedirect(route('student.pin'));
        $this->get('/siswa/pin')->assertOk();
        $this->post('/siswa/aktivasi', ['activation_code' => $data['activation_code']])->assertSessionHasErrors('activation_code');
        $this->post('/siswa/pin', $login)->assertSessionHasErrors('pin')->assertSessionMissing('_old_input.pin');
        $this->post('/siswa/pin', $login + ['pin_confirmation' => '012345'])->assertRedirect(route('student.dashboard'))->assertSessionHas('siswa_id', $entry->student_id);
        $this->assertNotSame('012345', $entry->refresh()->pin_hash);
        $this->get('/siswa/dashboard')->assertOk()->assertSee('Buka materi')->assertSee(route('ujian.mapel'));
        $this->get('/ujian/mapel')->assertOk()->assertDontSee('Buka materi');
        $this->post('/ujian/ganti-identitas')->assertSessionMissing('siswa_id')->assertSessionMissing('student_pin_id');
        $this->post('/ujian/identitas', $data)->assertRedirect(route('student.login'));
        $this->post('/siswa/kirim-ulang', $data)->assertSessionHasErrors('name');
        $this->post('/siswa/masuk', ['pin' => '222222'] + $login)->assertSessionHasErrors('name')->assertSessionMissing('siswa_id');
        $this->post('/siswa/masuk', $login)->assertRedirect(route('student.dashboard'))->assertSessionHas('student_pin_id', $entry->student_id);
        Mail::assertSentCount(2);
    }

    public function test_code_alone_selects_the_correct_registration_and_limits_guesses(): void
    {
        [$entry, $data] = $this->approved();
        $other = $entry->replicate();
        $other->email = 'second@example.test';
        $other->student_id = User::factory()->create(['name' => $entry->name, 'role' => 'siswa'])->id;
        $other->activation_hash = StudentRegistration::activationHash('000000123456');
        $other->save();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/siswa/aktivasi', ['activation_code' => '000000000000'])->assertSessionHasErrors('activation_code');
        }
        $this->post('/siswa/aktivasi', ['activation_code' => $data['activation_code']])->assertSessionMissing('student_activation');
        $this->travel(6)->minutes();
        $this->post('/siswa/aktivasi', ['activation_code' => '0000 0012 3456'])->assertSessionHas('student_activation.id', $other->id);
        $this->assertNull($entry->refresh()->email_verified_at);
    }

    public function test_same_name_never_logs_in_to_an_ambiguous_account(): void
    {
        [$entry, $data] = $this->approved();
        $pin = '095623';
        $entry->forceFill(['pin_hash' => bcrypt($pin), 'activation_hash' => null, 'activation_expires_at' => null])->save();
        $other = $entry->replicate();
        $other->email = 'other@example.test';
        $other->student_id = User::factory()->create(['name' => $entry->name, 'role' => 'siswa'])->id;
        $other->save();
        $credentials = ['name' => $entry->name, 'pin' => $pin];
        $this->post('/siswa/masuk', $credentials)->assertSessionHasErrors('name')->assertSessionMissing('siswa_id');
        $other->forceFill(['pin_hash' => bcrypt('005822')])->save();
        $this->post('/siswa/masuk', $credentials)->assertSessionHas('siswa_id', $entry->student_id);
    }

    public function test_admin_can_retry_after_smtp_rejects_activation(): void
    {
        $this->post('/register', $this->application());
        $entry = StudentRegistration::sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $original = Mail::getFacadeRoot();
        Mail::swap(\Mockery::mock(\Illuminate\Mail\MailManager::class));
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('550 User account has sent too many emails'));
        $this->post(route('admin.siswa.approve', $entry))
            ->assertSessionHas('registrationError', fn ($message) => str_contains($message, 'batas kirim'));
        $this->assertNotNull($entry->refresh()->student_id);
        $this->assertNull($entry->activation_hash);
        $this->get('/admin/siswa?bagian=persetujuan')->assertOk()->assertSee('Kirim ulang kode');
        Mail::swap($original);
        Mail::fake();
        $this->post(route('admin.siswa.resend', $entry))->assertSessionHas('status');
        Mail::assertSent(RegistrationStatus::class, fn ($mail) => $mail->approved && $mail->hasTo($entry->email));
        $this->assertNotNull($entry->refresh()->activation_hash);
        $this->post(route('admin.siswa.resend', $entry))->assertSessionHas('registrationError');
        Mail::assertSentCount(1);
    }

    public function test_reset_requires_registered_email_and_invalidates_old_sessions_and_links(): void
    {
        [$entry, $data] = $this->approved();
        $identity = ['name' => $data['name']];
        $reset = ['email' => strtoupper($data['email'])];
        $this->get('/siswa/masuk')->assertSee('Lupa PIN?');
        $this->get('/siswa/lupa-pin')->assertOk()->assertDontSee('name="name"', false)->assertSee('name="email"', false);
        $this->post('/siswa/lupa-pin', [])->assertSessionHasErrors('email');
        $this->post('/siswa/lupa-pin', $reset)->assertSessionHas('status');
        Mail::assertNotSent(StudentPinReset::class);
        $this->post('/siswa/aktivasi', ['activation_code' => $data['activation_code']]);
        $this->post('/siswa/pin', ['pin' => '012345', 'pin_confirmation' => '012345']);
        $oldSession = session()->only(['siswa_id', 'student_pin_id', 'student_pin_version']);
        $this->post('/siswa/lupa-pin', ['email' => 'unknown@example.test'])->assertSessionHas('status');
        Mail::assertNotSent(StudentPinReset::class);
        $this->post('/siswa/lupa-pin', $reset)->assertSessionHas('status');
        $this->post('/siswa/lupa-pin', $reset);
        Mail::assertSent(StudentPinReset::class, 1);
        $mail = Mail::sent(StudentPinReset::class)->first();
        $this->assertTrue($mail->hasTo($entry->email));
        $mail->assertSeeInHtml('Atur ulang PIN');
        $url = $mail->resetUrl;
        $pin = ['pin' => '001122', 'pin_confirmation' => '001122'];
        $this->post($url.'&fake=1', $pin)->assertRedirect(route('student.forgot'));
        $this->get($url)->assertOk()->assertSee('Simpan PIN baru')->assertSee(e($url), false);
        $this->post($url, ['pin' => '000000'] + $pin)->assertSessionHasErrors('pin');
        $this->post($url, $pin)->assertRedirect(route('student.login'));
        $this->post($url, $pin)->assertRedirect(route('student.forgot'));
        $this->travel(1)->minute();
        $this->withSession($oldSession)->get('/siswa/dashboard')->assertRedirect(route('student.login'));
        $this->post('/siswa/masuk', ['pin' => '012345'] + $identity)->assertSessionHasErrors('name');
        $this->post('/siswa/masuk', $pin + $identity)->assertRedirect(route('student.dashboard'));
        $this->travel(2)->minutes();
        $this->post('/siswa/lupa-pin', $reset);
        $url = Mail::sent(StudentPinReset::class)->last()->resetUrl;
        $this->travel(16)->minutes();
        $this->get($url)->assertRedirect(route('student.forgot'));
    }

    public function test_expired_code_and_resend_limits(): void
    {
        [$entry, $data] = $this->approved();
        $this->travel(16)->minutes();
        $this->post('/siswa/aktivasi', ['activation_code' => $data['activation_code']])->assertSessionHasErrors('activation_code');
        $this->post('/siswa/kirim-ulang', ['name' => $data['name'], 'phone' => $data['phone']])->assertRedirect(route('student.activate'))->assertSessionHas('status');
        $requested = $entry->refresh()->activation_requested_at;
        $this->assertNotNull($requested);
        $this->travel(2)->seconds();
        $this->post('/siswa/kirim-ulang', $data)->assertSessionHas('status');
        $this->assertTrue($requested->equalTo($entry->refresh()->activation_requested_at));
        Mail::assertSentCount(2);
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->post(route('admin.siswa.resend', $entry))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/siswa?bagian=persetujuan')->assertOk()->assertSee('Minta kode baru');
        $this->post(route('admin.siswa.resend', $entry))->assertSessionHas('status');
        $this->assertNull($entry->refresh()->activation_requested_at);
        auth()->logout();
        Mail::assertSentCount(3);
        $data['activation_code'] = Mail::sent(RegistrationStatus::class)->last()->code;
        $this->post('/siswa/aktivasi', $data)->assertRedirect(route('student.pin'));
        $this->travel(11)->minutes();
        $this->get('/siswa/pin')->assertRedirect(route('student.activate'));
    }

    public function test_admin_can_supply_a_missing_email_only_once_for_an_old_approval(): void
    {
        [$entry, $data] = $this->approved();
        $entry->update(['email' => null]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/siswa?bagian=persetujuan')->assertSee('Belum diisi');
        $url = route('admin.siswa.email', $entry);
        $this->post($url, ['notification_email' => $data['email']])->assertRedirect();
        $this->post($url, ['notification_email' => 'other@example.test'])->assertConflict();
        Mail::assertSentCount(3);
    }

    public function test_registration_rejects_mismatched_class_before_sending_email(): void
    {
        $data = $this->application();
        $data['paket_id'] = Paket::create(['nama' => 'Paket C', 'is_active' => true])->id;
        $this->post('/register', $data)->assertSessionHasErrors('kelas_id');
        Mail::assertNothingSent();
    }
}
