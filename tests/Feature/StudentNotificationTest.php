<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Kelas;
use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\Paket;
use App\Models\PushSubscription;
use App\Models\StudentRegistration;
use App\Notifications\StudentNotice;
use App\Services\StudentNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_notice_is_saved_for_the_bell_even_without_email_or_push(): void
    {
        $student = User::factory()->create(['role' => 'siswa', 'email' => null]);

        app(StudentNotifier::class)->send($student, new StudentNotice(
            'Tugas baru', 'Kerjakan tugas Bahasa Indonesia.', '/siswa/tugas', 'task',
        ));

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'notifiable_type' => User::class,
            'read_at' => null,
        ]);
        $this->assertSame('Tugas baru', $student->notifications()->first()->data['title']);
    }

    public function test_notification_endpoints_require_student_pin_session(): void
    {
        $this->get(route('student.notifications.index'))->assertForbidden();
        $this->post(route('student.notifications.subscribe'), [])->assertForbidden();
    }

    public function test_one_event_can_notify_multiple_students_with_distinct_notification_ids(): void
    {
        $students = User::factory()->count(2)->create(['role' => 'siswa', 'email' => null]);
        $notice = new StudentNotice('Jadwal baru', 'Pertemuan baru tersedia.', '/siswa/absensi', 'schedule');

        foreach ($students as $student) {
            app(StudentNotifier::class)->send($student, $notice);
        }

        $this->assertDatabaseCount('notifications', 2);
        $this->assertNotSame($students[0]->notifications()->first()->id, $students[1]->notifications()->first()->id);
    }

    public function test_class_notice_only_reaches_that_class_unless_all_package_access_is_requested(): void
    {
        $package = Paket::create(['nama' => 'Paket A']);
        $firstClass = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $secondClass = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 2']);
        $first = User::factory()->create(['role' => 'siswa', 'email' => null, 'kelas_id' => $firstClass->id]);
        $second = User::factory()->create(['role' => 'siswa', 'email' => null, 'kelas_id' => $secondClass->id]);
        $allPackages = User::factory()->create(['role' => 'siswa', 'email' => null, 'kelas_id' => $secondClass->id]);
        $allPackages->all_packages_access = true;
        $allPackages->save();

        app(StudentNotifier::class)->sendToClass($firstClass->id, new StudentNotice('Jadwal', 'Sesi baru', '/siswa/absensi', 'schedule'));
        $this->assertSame(1, $first->notifications()->count());
        $this->assertSame(0, $second->notifications()->count());
        $this->assertSame(0, $allPackages->notifications()->count());

        app(StudentNotifier::class)->sendToClass($firstClass->id, new StudentNotice('Materi', 'Materi baru', '/siswa/materi', 'material'), true);
        $this->assertSame(2, $first->notifications()->count());
        $this->assertSame(0, $second->notifications()->count());
        $this->assertSame(1, $allPackages->notifications()->count());
    }

    public function test_student_can_read_own_notice_and_register_a_browser_subscription(): void
    {
        $package = Paket::create(['nama' => 'Paket A']);
        $class = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $registration = new StudentRegistration(['name' => $student->name, 'email' => $student->email, 'kelas_id' => $class->id, 'profile' => []]);
        $registration->student_id = $student->id;
        $registration->pin_hash = 'test-pin-hash';
        $registration->save();
        $notice = new StudentNotice('Materi baru', 'Buka materimu.', '/siswa/materi', 'material');
        $student->notify($notice);
        $noticeId = $student->notifications()->first()->id;
        $this->withSession([
            'student_pin_id' => $student->id,
            'siswa_id' => $student->id,
            'student_pin_version' => $registration->pinVersion(),
        ]);

        $this->get(route('student.notifications.index'))->assertOk()->assertJsonPath('unread', 1);
        $this->get(route('student.dashboard'))->assertOk()->assertSee('aria-label="Notifikasi"', false);
        $this->post(route('student.notifications.read', $noticeId))->assertOk();
        $this->get(route('student.notifications.index'))->assertJsonPath('unread', 0);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-endpoint';
        $this->postJson(route('student.notifications.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'test-public-key', 'auth' => 'test-auth'],
        ])->assertOk();
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $student->id, 'endpoint_hash' => hash('sha256', $endpoint)]);
    }

    public function test_teacher_publishing_a_task_notifies_an_all_packages_student(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $subject = MataPelajaran::create(['nama' => 'Bahasa Indonesia']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package->id);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $student->all_packages_access = true;
        $student->save();
        $registration = StudentRegistration::create(['name' => $student->name, 'kelas_id' => $class->id, 'profile' => []]);
        $registration->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();
        $dueAt = now('Asia/Jakarta')->addDays(3)->setTime(20, 0)->format('Y-m-d H:i:s');

        $this->actingAs($teacher)->post(route('admin.materi.store'), [
            'paket_id' => $package->id,
            'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 1',
            'title' => 'Tugas Uji Notifikasi',
            'material_type' => 'lkpd',
            'assignment_instructions' => 'Unggah satu halaman jawaban sebagai PDF.',
            'assignment_due_at' => $dueAt,
            'assignment_max_score' => 100,
            'status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $task = LearningMaterial::where('title', 'Tugas Uji Notifikasi')->sole();
        $this->assertSame($teacher->id, $task->created_by);
        $this->assertNotNull($task->published_at);
        $this->assertSame($dueAt, $task->assignment_due_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        $this->assertSame('Tugas baru', $student->notifications()->sole()->data['title']);
        $this->withSession([
            'student_pin_id' => $student->id,
            'siswa_id' => $student->id,
            'student_pin_version' => $registration->pinVersion(),
        ])->get(route('student.tasks'))->assertOk()->assertSee('Tugas Uji Notifikasi')->assertSee('20:00 WIB');
    }

    public function test_shared_device_subscription_rebinds_and_unsubscribes_cleanly(): void
    {
        $package = Paket::create(['nama' => 'Paket A']);
        $class = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $s1 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        $s2 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);

        $r1 = StudentRegistration::create(['name' => $s1->name, 'kelas_id' => $class->id, 'profile' => []]);
        $r1->forceFill(['student_id' => $s1->id, 'pin_hash' => bcrypt('123456')])->save();
        $r2 = StudentRegistration::create(['name' => $s2->name, 'kelas_id' => $class->id, 'profile' => []]);
        $r2->forceFill(['student_id' => $s2->id, 'pin_hash' => bcrypt('654321')])->save();

        $endpoint = 'https://fcm.googleapis.com/fcm/send/shared-device';

        // Student 1 subscribes
        $this->withSession([
            'student_pin_id' => $s1->id,
            'siswa_id' => $s1->id,
            'student_pin_version' => $r1->pinVersion(),
        ])->postJson(route('student.notifications.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'k1', 'auth' => 'a1'],
        ])->assertOk();

        // Student 1 unsubscribes on logout
        $this->deleteJson(route('student.notifications.unsubscribe'), [
            'endpoint' => $endpoint,
        ])->assertOk();
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint_hash' => hash('sha256', $endpoint)]);

        // Student 2 logs in and binds the same browser endpoint without duplication
        $this->withSession([
            'student_pin_id' => $s2->id,
            'siswa_id' => $s2->id,
            'student_pin_version' => $r2->pinVersion(),
        ])->postJson(route('student.notifications.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'k2', 'auth' => 'a2'],
        ])->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $s2->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);
    }

    public function test_notification_click_when_logged_out_redirects_to_intended_url_after_pin_login(): void
    {
        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id, 'name' => 'Siswa Push']);
        $reg = StudentRegistration::create(['name' => 'Siswa Push', 'kelas_id' => $class->id, 'profile' => []]);
        $reg->forceFill(['student_id' => $student->id, 'pin_hash' => bcrypt('123456')])->save();

        // Opening task link while logged out redirects to student login with intended URL saved
        $this->get(route('student.tasks'))->assertRedirect(route('student.login'));

        $this->post(route('student.login'), [
            'name' => 'Siswa Push',
            'pin' => '123456',
        ])->assertRedirect(route('student.tasks'));
    }

    public function test_invalid_push_config_does_not_fail_task_publication(): void
    {
        config([
            'services.webpush.public_key' => 'invalid-public-key',
            'services.webpush.private_key' => 'invalid-private-key',
        ]);

        $package = Paket::create(['nama' => 'Paket A', 'is_active' => true]);
        $class = Kelas::create(['paket_id' => $package->id, 'nama' => 'Kelas 1']);
        $subject = MataPelajaran::create(['nama' => 'IPA']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $teacher->paketAjar()->attach($package->id);
        $student = User::factory()->create(['role' => 'siswa', 'kelas_id' => $class->id]);
        PushSubscription::create([
            'user_id' => $student->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/broken-test',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/broken-test'),
            'p256dh' => 'invalid',
            'auth' => 'invalid',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->actingAs($teacher)->post(route('admin.materi.store'), [
            'paket_id' => $package->id,
            'kelas_id' => $class->id,
            'mata_pelajaran_id' => $subject->id,
            'chapter' => 'Bab 2',
            'title' => 'Tugas Tahan Error Push',
            'material_type' => 'lkpd',
            'assignment_instructions' => 'Kerjakan soal.',
            'assignment_due_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d H:i:s'),
            'assignment_max_score' => 100,
            'status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('learning_materials', ['title' => 'Tugas Tahan Error Push']);
        $this->assertSame(1, $student->notifications()->count());
    }
}
