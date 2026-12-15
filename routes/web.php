<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HasilUjianController;
use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\UjianController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->isGuru()) {
        return redirect()->route('admin.hasil.index');
    }

    return view('dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'role:admin,guru'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/hasil', [HasilUjianController::class, 'index'])->name('hasil.index');
        Route::get('/hasil/{attempt}', [HasilUjianController::class, 'show'])->name('hasil.show');
        Route::patch('/hasil/{attempt}/nilai', [HasilUjianController::class, 'nilaiEssay'])->name('hasil.nilai');

        Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
        Route::get('/ujian/{ujian}', [UjianController::class, 'show'])->name('ujian.show');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/paket', [PaketController::class, 'index'])->name('paket.index');
        Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
