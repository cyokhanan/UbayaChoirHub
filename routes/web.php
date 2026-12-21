<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AturanForwardChainingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalLatihanController;
use App\Http\Controllers\KriteriaPenilaianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PenilaianEvaluasiController;
use App\Http\Controllers\PeriodeEvaluasiController;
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
        Route::put('/jadwal/{jadwalLatihan}', [JadwalLatihanController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/{jadwalLatihan}', [JadwalLatihanController::class, 'destroy'])->name('jadwal.destroy');

        Route::get('/evaluasi', [PenilaianEvaluasiController::class, 'index'])->name('evaluasi.index');
        Route::post('/evaluasi', [PenilaianEvaluasiController::class, 'store'])->name('evaluasi.store');
        Route::get('/evaluasi/{penilaian}', [PenilaianEvaluasiController::class, 'show'])->name('evaluasi.show');
        Route::put('/evaluasi/{penilaian}', [PenilaianEvaluasiController::class, 'update'])->name('evaluasi.update');
        Route::delete('/evaluasi/{penilaian}', [PenilaianEvaluasiController::class, 'destroy'])->name('evaluasi.destroy');

        Route::get('/aturan', [AturanForwardChainingController::class, 'index'])->name('aturan.index');
        Route::post('/aturan', [AturanForwardChainingController::class, 'store'])->name('aturan.store');
        Route::post('/aturan/terapkan-ulang', [AturanForwardChainingController::class, 'terapkanUlang'])->name('aturan.terapkan-ulang');
        Route::put('/aturan/{aturan}', [AturanForwardChainingController::class, 'update'])->name('aturan.update');
        Route::delete('/aturan/{aturan}', [AturanForwardChainingController::class, 'destroy'])->name('aturan.destroy');

        Route::get('/periode', [PeriodeEvaluasiController::class, 'index'])->name('periode.index');
        Route::post('/periode', [PeriodeEvaluasiController::class, 'store'])->name('periode.store');
        Route::put('/periode/{periode}', [PeriodeEvaluasiController::class, 'update'])->name('periode.update');
        Route::patch('/periode/{periode}/aktifkan', [PeriodeEvaluasiController::class, 'aktifkan'])->name('periode.aktifkan');
        Route::patch('/periode/{periode}/arsipkan', [PeriodeEvaluasiController::class, 'arsipkan'])->name('periode.arsipkan');
        Route::delete('/periode/{periode}', [PeriodeEvaluasiController::class, 'destroy'])->name('periode.destroy');

        Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
        Route::put('/anggota/{user}', [AnggotaController::class, 'update'])->name('anggota.update');
        Route::patch('/anggota/{user}/status', [AnggotaController::class, 'status'])->name('anggota.status');

        Route::get('/kriteria', [KriteriaPenilaianController::class, 'index'])->name('kriteria.index');
        Route::put('/kriteria/{kriteria}', [KriteriaPenilaianController::class, 'update'])->name('kriteria.update');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });
});

require __DIR__.'/auth.php';