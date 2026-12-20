<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRegistrationListTest extends TestCase
{
    use RefreshDatabase;

    private function registration(bool $approved): StudentRegistration
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['nama' => 'Kelas 1', 'paket_id' => $package->id]);
        $registration = StudentRegistration::create([
            'name' => 'Nadia', 'email' => 'nadia@example.com', 'kelas_id' => $class->id,
            'email_verified_at' => now(), 'profile' => [],
        ]);
        if ($approved) {
            $registration->student_id = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id])->id;
            $registration->save();
        }

        return $registration;
    }

    public function test_admin_can_remove_and_restore_activation_entries_without_deleting_students(): void
    {
        $entry = $this->registration(true);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.siswa.index', ['bagian' => 'persetujuan']))->assertSee('Hapus dari daftar')->assertSee('Kosongkan daftar');
        $this->delete(route('admin.siswa.activation.dismiss', $entry))->assertRedirect();
        $this->assertNotNull($entry->fresh()->activation_dismissed_at);
        $this->assertDatabaseHas('users', ['id' => $entry->student_id]);
        $this->get(route('admin.siswa.index', ['bagian' => 'persetujuan', 'aktivasi_dihapus' => 1]))->assertSee('Kembalikan');
        $this->patch(route('admin.siswa.activation.restore', $entry))->assertRedirect();
        $this->assertNull($entry->fresh()->activation_dismissed_at);
        $this->delete(route('admin.siswa.activation.clear'))->assertRedirect();
        $this->assertNotNull($entry->fresh()->activation_dismissed_at);
    }

    public function test_only_admins_can_delete_pending_registrations_and_approved_entries_are_protected(): void
    {
        $pending = $this->registration(false);
        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->delete(route('admin.siswa.registration.destroy', $pending))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->delete(route('admin.siswa.registration.destroy', $pending))->assertRedirect();
        $this->assertDatabaseMissing('student_registrations', ['id' => $pending->id]);
        $approved = $this->registration(true);
        $this->delete(route('admin.siswa.registration.destroy', $approved))->assertConflict();
        $this->assertDatabaseHas('student_registrations', ['id' => $approved->id]);
    }

    public function test_student_list_renders_identity_cards_and_activation_details(): void
    {
        $entry = $this->registration(true);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.siswa.index'))
            ->assertOk()
            ->assertSee('Kartu tanda pelajar')
            ->assertSee('Cek detail')
            ->assertDontSee('Aktivasi · '.$entry->name);
        $this->get(route('admin.siswa.index', ['bagian' => 'persetujuan']))
            ->assertOk()->assertSee('Menunggu pembuatan PIN')->assertSee('Aktivasi · '.$entry->name);
        $this->get(route('admin.siswa.index', ['bagian' => 'paket']))
            ->assertOk()->assertSee('Lihat kelas')->assertDontSee('Kartu tanda pelajar');
        $this->get(route('admin.siswa.show', $entry->student_id))
            ->assertOk()->assertSee('Pratinjau kartu')->assertSee('Data siswa')
            ->assertSee('Riwayat materi')->assertSee('Riwayat ujian');
    }
}
