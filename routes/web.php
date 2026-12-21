<?php

use App\Http\Controllers\AturanForwardChainingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalLatihanController;
use App\Http\Controllers\PenilaianEvaluasiController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Khusus Pelatih
    Route::middleware('role:pelatih')->group(function () {
        Route::get('/jadwal', [JadwalLatihanController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal', [JadwalLatihanController::class, 'store'])->name('jadwal.store');
        Route::delete('/jadwal/{jadwalLatihan}', [JadwalLatihanController::class, 'destroy'])->name('jadwal.destroy');

        Route::get('/evaluasi', [PenilaianEvaluasiController::class, 'index'])->name('evaluasi.index');
        Route::post('/evaluasi', [PenilaianEvaluasiController::class, 'store'])->name('evaluasi.store');

        Route::get('/aturan', [AturanForwardChainingController::class, 'index'])->name('aturan.index');
        Route::post('/aturan', [AturanForwardChainingController::class, 'store'])->name('aturan.store');
        Route::put('/aturan/{aturan}', [AturanForwardChainingController::class, 'update'])->name('aturan.update');
        Route::delete('/aturan/{aturan}', [AturanForwardChainingController::class, 'destroy'])->name('aturan.destroy');
    });
});

require __DIR__.'/auth.php';