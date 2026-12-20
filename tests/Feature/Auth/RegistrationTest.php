<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationStatus;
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
        $this->get('/admin/siswa')->assertOk()->assertSee($data['email']);
        $this->post($url)->assertRedirect(route('admin.siswa.index'));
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
        $this->post(route('admin.siswa.approve', $entry))->assertRedirect(route('admin.siswa.index'));
        auth()->logout();

        return [$entry->refresh(), ['activation_code' => Mail::sent(RegistrationStatus::class)->last()->code] + $data];
    }

    public function test_student_activates_once_then_logs_in_by_name_and_pin(): void
    {
        [$entry, $data] = $this->approved();
        $login = ['name' => 'siswa  contoh', 'pin' => '012345'];
        $this->get('/siswa/masuk')->assertOk();
        $this->get('/siswa/aktivasi')->assertOk();
        $this->post('/ujian/identitas', $data)->assertRedirect(route('student.activate'))->assertSessionMissing('siswa_id');
        $this->post('/siswa/pin', $login)->assertRedirect(route('student.activate'));
        $this->post('/siswa/aktivasi', ['phone' => '0811111111'] + $data)->assertSessionHasErrors('name')->assertSessionMissing('_old_input.activation_code');
        $this->post('/siswa/aktivasi', ['phone' => '+6281234567890'] + $data)->assertRedirect(route('student.pin'));
        $this->get('/siswa/pin')->assertOk();
        $this->post('/siswa/aktivasi', $data)->assertSessionHasErrors('name');
        $this->post('/siswa/pin', $login)->assertSessionHasErrors('pin')->assertSessionMissing('_old_input.pin');
        $this->post('/siswa/pin', $login + ['pin_confirmation' => '012345'])->assertSessionHas('siswa_id', $entry->student_id);
        $this->assertNotSame('012345', $entry->refresh()->pin_hash);
        $this->get('/ujian/mapel')->assertOk()->assertSee('Buka materi');
        $this->post('/ujian/ganti-identitas')->assertSessionMissing('siswa_id')->assertSessionMissing('student_pin_id');
        $this->post('/ujian/identitas', $data)->assertRedirect(route('student.login'));
        $this->post('/siswa/kirim-ulang', $data)->assertSessionHasErrors('name');
        $this->post('/siswa/masuk', ['pin' => '222222'] + $login)->assertSessionHasErrors('name')->assertSessionMissing('siswa_id');
        $this->post('/siswa/masuk', $login)->assertSessionHas('student_pin_id', $entry->student_id);
        Mail::assertSentCount(2);
    }

    public function test_same_name_never_logs_in_to_an_ambiguous_account(): void
    {
        [$entry, $data] = $this->approved();
        $pin = '095623';
        $entry->forceFill(['pin_hash' => bcrypt($pin)])->save();
        $other = $entry->replicate();
        $other->email = 'other@example.test';
        $other->student_id = User::factory()->create(['name' => $entry->name, 'role' => 'siswa'])->id;
        $other->save();
        $credentials = ['name' => $entry->name, 'pin' => $pin];
        $this->post('/siswa/masuk', $credentials)->assertSessionHasErrors('name')->assertSessionMissing('siswa_id');
        $other->forceFill(['pin_hash' => bcrypt('005822')])->save();
        $this->post('/siswa/masuk', $credentials)->assertSessionHas('siswa_id', $entry->student_id);
    }

    public function test_expired_code_and_resend_limits(): void
    {
        [$entry, $data] = $this->approved();
        $this->travel(16)->minutes();
        $this->post('/siswa/aktivasi', $data)->assertSessionHasErrors('name');
        $this->post('/siswa/kirim-ulang', $data)->assertRedirect(route('student.activate'));
        $this->post('/siswa/kirim-ulang', $data)->assertSessionHasErrors('phone');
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
        $this->get('/admin/siswa')->assertSee('Lengkapi email');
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
