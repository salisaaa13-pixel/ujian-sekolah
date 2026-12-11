<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SiswaController;

// =========================================
// HALAMAN LOGIN
// =========================================
Route::get('/', function () {
    return view('auth.login');
})->name('login');

// =========================================
// PROSES LOGIN
// =========================================
Route::post('/login/admin', [AuthController::class, 'loginAdmin'])
    ->name('login.admin');

Route::post('/login/guru', [AuthController::class, 'loginGuru'])
    ->name('login.guru');

Route::post('/login/siswa', [AuthController::class, 'loginSiswa'])
    ->name('login.siswa');

// =========================================
// ROUTE SETELAH LOGIN
// =========================================
Route::middleware(['auth'])->group(function () {

    // LOGOUT
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // =====================================
    // DASHBOARD ADMIN
    // =====================================
    Route::get('/admin/dashboard', function () {

        if (auth()->user()->role !== 'admin') {
            abort(403, 'Halaman ini hanya untuk Admin.');
        }

        return view('admin.dashboard');

    })->name('admin.dashboard');

    // =====================================
    // DASHBOARD GURU
    // =====================================
    Route::get('/guru/dashboard', [DashboardController::class, 'guru'])
        ->name('guru.dashboard');

    // =====================================
    // DATA SISWA
    // =====================================
    Route::get('/guru/siswa', [GuruController::class, 'indexSiswa'])
        ->name('guru.siswa');

    Route::get('/guru/siswa/tambah', [GuruController::class, 'createSiswa'])
        ->name('guru.siswa.create');

    Route::post('/guru/siswa', [GuruController::class, 'storeSiswa'])
        ->name('guru.siswa.store');

    Route::get('/guru/siswa/{id}/edit', [GuruController::class, 'editSiswa'])
        ->name('guru.siswa.edit');

    Route::put('/guru/siswa/{id}', [GuruController::class, 'updateSiswa'])
        ->name('guru.siswa.update');

    Route::delete('/guru/siswa/{id}', [GuruController::class, 'destroySiswa'])
        ->name('guru.siswa.destroy');

    // =====================================
    // DATA MATA PELAJARAN
    // =====================================
    Route::get('/guru/mapel', [GuruController::class, 'indexMapel'])
        ->name('guru.mapel');

    // =====================================
    // DATA UJIAN
    // =====================================
    Route::get('/guru/ujian', [GuruController::class, 'indexUjian'])
        ->name('guru.ujian');

    // =====================================
    // HASIL UJIAN GURU
    // =====================================
    Route::get('/guru/hasil', [GuruController::class, 'indexHasil'])
        ->name('guru.hasil');

    // =====================================
    // DASHBOARD SISWA
    // =====================================
    Route::get('/siswa/dashboard', [DashboardController::class, 'siswa'])
        ->name('siswa.dashboard');

    // =====================================
    // PETUNJUK UJIAN SISWA
    // =====================================
    Route::get('/siswa/ujian/{id}/petunjuk', [SiswaController::class, 'petunjukUjian'])
        ->name('siswa.ujian.petunjuk');

});
