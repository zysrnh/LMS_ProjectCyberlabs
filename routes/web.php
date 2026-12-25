<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\LeaderboardController as AdminLeaderboardController;
use App\Http\Controllers\StudentLeaderboardController;
use App\Http\Controllers\Admin\AcademicScheduleController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HasilUjianController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\UjianController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiswaUjianController;
use App\Http\Controllers\StudentAccessController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentMaterialController;
use App\Http\Controllers\StudentNotificationController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Middleware\EnsureExamsOpen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/bahasa', function (Request $request) {
    $locale = $request->validate(['locale' => 'required|in:id,en'])['locale'];
    $request->session()->put('locale', $locale);

    $previous = url()->previous();
    $destination = parse_url($previous, PHP_URL_HOST) === $request->getHost()
        ? $previous : route('landing');

    return redirect($destination)->withCookie(cookie()->forever('lms_locale', $locale));
})->name('language.switch');

Route::view('/', 'landing')->name('landing');

Route::prefix('siswa')->name('student.')->controller(StudentAccessController::class)->group(function () {
    Route::get('/masuk', 'loginForm')->name('login');
    Route::get('/aktivasi', 'activationForm')->name('activate');
    Route::view('/lupa-pin', 'auth.forgot-student-pin')->name('forgot');
    Route::get('/atur-ulang-pin/{id}', 'resetForm')->whereNumber('id')->name('reset');
    Route::get('/pin', 'pinForm')->name('pin');
    Route::middleware('throttle:12,1')->group(function () {
        Route::post('/masuk', 'login');
        Route::post('/aktivasi', 'identify');
        Route::post('/kirim-ulang', 'requestActivation')->name('resend');
        Route::post('/lupa-pin', 'sendResetLink');
        Route::post('/atur-ulang-pin/{id}', 'resetPin')->whereNumber('id');
        Route::post('/pin', 'setPin');
    });
});

Route::get('/siswa/profil/foto', [StudentProfileController::class, 'photo'])->name('student.photo');
Route::get('/siswa/profil', [StudentProfileController::class, 'edit'])->name('student.profile');
Route::patch('/siswa/profil', [StudentProfileController::class, 'update'])->name('student.profile.update');
Route::prefix('siswa/materi')->controller(StudentMaterialController::class)->group(function () {
    Route::get('/', 'index')->name('student.materials');
    Route::get('/editor-gambar/{file}', 'editorImage')->where('file', '[A-Za-z0-9._-]+')->name('student.materials.editor-image');
    Route::get('/{id}', 'show')->name('student.materials.show');
    Route::get('/{id}/file/{file}', 'file')->name('student.materials.file');
    Route::post('/{id}/halaman', 'page')->name('student.materials.page');
    Route::post('/{id}/kuis', 'quiz')->name('student.materials.quiz');
    Route::post('/{id}/kumpulkan', 'submitAssignment')->name('student.materials.submit');
    Route::post('/{id}/waktu', 'track')->name('student.materials.track');
    Route::post('/{id}/selesai', 'complete')->name('student.materials.complete');
});
Route::get('siswa/tugas', [StudentMaterialController::class, 'tasks'])->name('student.tasks');
Route::get('/siswa/dashboard', [SiswaUjianController::class, 'dashboard'])->name('student.dashboard');
Route::prefix('siswa/notifikasi')->name('student.notifications.')->controller(StudentNotificationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{id}/baca', 'read')->name('read');
    Route::post('/perangkat', 'subscribe')->name('subscribe');
    Route::delete('/perangkat', 'unsubscribe')->name('unsubscribe');
});
Route::get('/siswa/absensi', [StudentAttendanceController::class, 'index'])->name('student.attendance');
Route::get('/siswa/leaderboard', [StudentLeaderboardController::class, 'index'])->name('student.leaderboard');
Route::post('/siswa/ganti-kelas', [StudentAccessController::class, 'switchClass'])->name('student.class.switch');
Route::post('/ujian/ganti-identitas', [SiswaUjianController::class, 'gantiIdentitas'])->name('ujian.identitas.ganti');
Route::get('/ujian/nilai', [SiswaUjianController::class, 'nilai'])->name('ujian.nilai');
Route::get('/ujian/{attempt}/selesai', [SiswaUjianController::class, 'selesaiView'])->name('ujian.selesai.view');
Route::middleware(EnsureExamsOpen::class)->group(function () {
    Route::get('/ujian/identitas', [SiswaUjianController::class, 'identitas'])->name('ujian.identitas');
    Route::post('/ujian/identitas', [SiswaUjianController::class, 'simpanIdentitas'])->name('ujian.identitas.simpan');
    Route::get('/ujian/mapel', [SiswaUjianController::class, 'mapel'])->name('ujian.mapel');
    Route::post('/ujian/{ujian}/mulai', [SiswaUjianController::class, 'mulai'])->name('ujian.mulai');
    Route::get('/ujian/{attempt}/kerjakan', [SiswaUjianController::class, 'kerjakan'])->name('ujian.kerjakan');
    Route::post('/ujian/{attempt}/simpan', [SiswaUjianController::class, 'simpanJawaban'])->name('ujian.simpan');
    Route::post('/ujian/{attempt}/upload-video', [SiswaUjianController::class, 'uploadVideo'])->name('ujian.uploadVideo');
    Route::post('/ujian/{attempt}/selesai', [SiswaUjianController::class, 'submitUjian'])->name('ujian.submit');
});

// Redirect dashboard setelah login Breeze (Admin / Guru)
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isAdmin() || $user->isPengawas()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isGuru()) {
        return redirect()->route('admin.hasil.index');
    }

    return redirect()->route('ujian.identitas');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'role:superadmin,admin,guru,pengawas'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/leaderboard', [AdminLeaderboardController::class, 'index'])->name('leaderboard.index');
        Route::get('/absensi', [AttendanceController::class, 'index'])->name('absensi.index');
        Route::get('/absensi/rekap', [AttendanceController::class, 'recap'])->name('absensi.recap');
        Route::get('/jadwal', [AcademicScheduleController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/export', [AcademicScheduleController::class, 'export'])->name('jadwal.export');
        Route::patch('/jadwal/pertemuan/{session}/link', [AcademicScheduleController::class, 'updateMeetingLink'])->name('jadwal.sessions.link');

        Route::middleware('role:superadmin,admin,guru')->group(function () {
            Route::post('/absensi', [AttendanceController::class, 'store'])->name('absensi.store');
            Route::post('/absensi/sesi/{session}', [AttendanceController::class, 'storeSession'])->name('absensi.sessions.store');
            Route::post('/absensi/guru/catat', [AttendanceController::class, 'check'])->name('absensi.check');
            Route::post('materi/impor-kuis', [MaterialController::class, 'importQuiz'])->name('materi.quiz.import');
            Route::post('materi/editor-gambar', [MaterialController::class, 'uploadEditorImage'])->name('materi.editor-image');
            Route::post('materi/editor-impor-word', [MaterialController::class, 'importWordToEditor'])->name('materi.editor-import-word');
            Route::patch('materi/{materi}/buka-kuis', [MaterialController::class, 'releaseQuiz'])->name('materi.quiz.release');
            Route::get('materi/{materi}/pengumpulan', [MaterialController::class, 'submissions'])->name('materi.submissions');
            Route::get('materi/{materi}/pengumpulan/{submission}/file', [MaterialController::class, 'submissionFile'])->name('materi.submissions.file');
            Route::patch('materi/{materi}/pengumpulan/{submission}', [MaterialController::class, 'gradeSubmission'])->name('materi.submissions.grade');
            Route::resource('materi', MaterialController::class)->except(['index', 'show']);
        });
        Route::get('materi/editor-gambar/{file}', [MaterialController::class, 'editorImage'])->where('file', '[A-Za-z0-9._-]+')->name('materi.editor-image.show');
        Route::resource('materi', MaterialController::class)->only(['index', 'show']);
        Route::get('penugasan', [MaterialController::class, 'assignments'])->name('penugasan.index');
        Route::get('materi/{materi}/file/{file}', [MaterialController::class, 'file'])->name('materi.file');

        Route::get('/hasil', [HasilUjianController::class, 'index'])->name('hasil.index');
        Route::get('/hasil/export', [HasilUjianController::class, 'export'])->name('hasil.export');
        Route::post('/hasil/publikasikan', [HasilUjianController::class, 'publishAll'])->name('hasil.publishAll');
        Route::get('/hasil/{attempt}', [HasilUjianController::class, 'show'])->name('hasil.show');
        Route::patch('/hasil/{attempt}/nilai', [HasilUjianController::class, 'nilaiEssay'])->name('hasil.nilai');
        Route::patch('/hasil/{attempt}/publikasikan', [HasilUjianController::class, 'togglePublish'])->name('hasil.togglePublish');
        Route::delete('/hasil/{attempt}', [HasilUjianController::class, 'destroy'])->name('hasil.destroy');

        Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
        Route::patch('/ujian/urutan', [UjianController::class, 'updateUrutan'])->name('ujian.urutan');
        Route::get('/ujian/{ujian}', [UjianController::class, 'show'])->name('ujian.show');
        Route::patch('/ujian/{ujian}/soal/{soal}', [UjianController::class, 'updateSoal'])->name('ujian.soal.update');

        Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('/siswa/{id}', [SiswaController::class, 'show'])->whereNumber('id')->name('siswa.show');
        Route::get('/siswa/{id}/foto', [SiswaController::class, 'photo'])->whereNumber('id')->name('siswa.photo');
    });

Route::get('/admin/paket', [PaketController::class, 'index'])
    ->middleware(['auth', 'role:superadmin,admin,pengawas'])->name('admin.paket.index');

Route::middleware(['auth', 'role:superadmin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::patch('/akses-ujian', [DashboardController::class, 'updateExamAccess'])->name('exams.access');
        Route::get('/absensi/template', [AttendanceController::class, 'template'])->name('absensi.template');
        Route::post('/absensi/import', [AttendanceController::class, 'import'])->name('absensi.import');
        Route::get('/jadwal/template', [AcademicScheduleController::class, 'template'])->name('jadwal.template');
        Route::get('/jadwal/template-sesi-absensi', [AcademicScheduleController::class, 'sessionTemplate'])->name('jadwal.sessions.template');
        Route::post('/jadwal/import-sesi-absensi', [AcademicScheduleController::class, 'importSessions'])->name('jadwal.sessions.import');
        Route::post('/jadwal/pertemuan', [AcademicScheduleController::class, 'saveSession'])->name('jadwal.sessions.store');
        Route::post('/jadwal/pertemuan/batch', [AcademicScheduleController::class, 'storeSessions'])->name('jadwal.sessions.batch');
        Route::patch('/jadwal/pertemuan/{session}', [AcademicScheduleController::class, 'saveSession'])->name('jadwal.sessions.update');
        Route::delete('/jadwal/pertemuan/{session}', [AcademicScheduleController::class, 'destroySession'])->name('jadwal.sessions.destroy');
        Route::post('/jadwal/import', [AcademicScheduleController::class, 'import'])->name('jadwal.import');
        Route::post('/jadwal', [AcademicScheduleController::class, 'save'])->name('jadwal.store');
        Route::patch('/jadwal/{jadwal}', [AcademicScheduleController::class, 'save'])->name('jadwal.update');
        Route::delete('/jadwal/{jadwal}', [AcademicScheduleController::class, 'destroy'])->name('jadwal.destroy');
        Route::post('/agenda-akademik', [AcademicScheduleController::class, 'storeEvent'])->name('agenda.store');
        Route::delete('/agenda-akademik/{agenda}', [AcademicScheduleController::class, 'destroyEvent'])->name('agenda.destroy');
        Route::get('/akses', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/akses', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/akses/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::get('/siswa/template', [SiswaController::class, 'downloadTemplate'])->name('siswa.template');
        Route::post('/siswa/pendaftaran/{registration}/setujui', [SiswaController::class, 'approve'])->name('siswa.approve');
        Route::post('/siswa/pendaftaran/{registration}/kirim-ulang', [SiswaController::class, 'resendActivation'])->middleware('throttle:10,1')->name('siswa.resend');
        Route::post('/siswa/pendaftaran/{registration}/email', [SiswaController::class, 'addEmail'])->name('siswa.email');
        Route::delete('/siswa/pendaftaran/{registration}', [SiswaController::class, 'destroyPendingRegistration'])->name('siswa.registration.destroy');
        Route::delete('/siswa/aktivasi', [SiswaController::class, 'dismissAllActivations'])->name('siswa.activation.clear');
        Route::delete('/siswa/aktivasi/{registration}', [SiswaController::class, 'dismissActivation'])->name('siswa.activation.dismiss');
        Route::patch('/siswa/aktivasi/{registration}', [SiswaController::class, 'restoreActivation'])->name('siswa.activation.restore');
        Route::post('/siswa', [SiswaController::class, 'store'])->name('siswa.store');
        Route::delete('/siswa/hapus-massal', [SiswaController::class, 'destroyMany'])->name('siswa.destroyMany');
        Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])->whereNumber('id')->name('siswa.destroy');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
