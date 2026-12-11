
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PlatformAuthController;
use App\Http\Controllers\DashboardController;

use App\Http\Controllers\AdminGuruController;
use App\Http\Controllers\AdminSiswaController;
use App\Http\Controllers\AdminMapelController;
use App\Http\Controllers\AdminUjianController;
use App\Http\Controllers\AdminHasilUjianController;

use App\Http\Controllers\GuruController;

/*
|--------------------------------------------------------------------------
| HALAMAN LOGIN
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('auth.login');
})->name('login');

/*
|--------------------------------------------------------------------------
| PROSES LOGIN
|--------------------------------------------------------------------------
*/

Route::post('/login/admin', [AuthController::class, 'loginAdmin'])
    ->name('login.admin');

Route::post('/login/guru', [AuthController::class, 'loginGuru'])
    ->name('login.guru');

Route::post('/login/siswa', [AuthController::class, 'loginSiswa'])
    ->name('login.siswa');

/*
|--------------------------------------------------------------------------
| LOGIN PLATFORM
|--------------------------------------------------------------------------
*/

Route::get('/platform/login', [PlatformAuthController::class, 'showLogin'])
    ->name('platform.login');

Route::post('/platform/login', [PlatformAuthController::class, 'login'])
    ->name('platform.login.process');

/*
|--------------------------------------------------------------------------
| ROUTE SETELAH LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/dashboard', function () {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        return view('admin.dashboard');
    })->name('admin.dashboard');

    /*
    |--------------------------------------------------------------------------
    | DATA GURU ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/guru', [AdminGuruController::class, 'index'])
        ->name('admin.guru.index');

    Route::get('/admin/guru/create', [AdminGuruController::class, 'create'])
        ->name('admin.guru.create');

    Route::post('/admin/guru', [AdminGuruController::class, 'store'])
        ->name('admin.guru.store');

    Route::get('/admin/guru/{id}/edit', [AdminGuruController::class, 'edit'])
        ->name('admin.guru.edit');

    Route::put('/admin/guru/{id}', [AdminGuruController::class, 'update'])
        ->name('admin.guru.update');

    Route::delete('/admin/guru/{id}', [AdminGuruController::class, 'destroy'])
        ->name('admin.guru.destroy');

    /*
    |--------------------------------------------------------------------------
    | DATA SISWA ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/siswa', [AdminSiswaController::class, 'index'])
        ->name('admin.siswa.index');

    Route::get('/admin/siswa/create', [AdminSiswaController::class, 'create'])
        ->name('admin.siswa.create');

    Route::post('/admin/siswa', [AdminSiswaController::class, 'store'])
        ->name('admin.siswa.store');

    Route::get('/admin/siswa/{id}/edit', [AdminSiswaController::class, 'edit'])
        ->name('admin.siswa.edit');

    Route::put('/admin/siswa/{id}', [AdminSiswaController::class, 'update'])
        ->name('admin.siswa.update');

    Route::delete('/admin/siswa/{id}', [AdminSiswaController::class, 'destroy'])
        ->name('admin.siswa.destroy');

    /*
    |--------------------------------------------------------------------------
    | DATA MAPEL ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/mapel', [AdminMapelController::class, 'index'])
        ->name('admin.mapel.index');

    Route::post('/admin/mapel', [AdminMapelController::class, 'store'])
        ->name('admin.mapel.store');

    Route::put('/admin/mapel/{id}', [AdminMapelController::class, 'update'])
        ->name('admin.mapel.update');

    Route::delete('/admin/mapel/{id}', [AdminMapelController::class, 'destroy'])
        ->name('admin.mapel.destroy');

    /*
    |--------------------------------------------------------------------------
    | DATA UJIAN ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/ujian', [AdminUjianController::class, 'index'])
        ->name('admin.ujian.index');

    Route::get('/admin/ujian/create', [AdminUjianController::class, 'create'])
        ->name('admin.ujian.create');

    Route::post('/admin/ujian', [AdminUjianController::class, 'store'])
        ->name('admin.ujian.store');

    Route::get('/admin/ujian/{id}/edit', [AdminUjianController::class, 'edit'])
        ->name('admin.ujian.edit');

    Route::put('/admin/ujian/{id}', [AdminUjianController::class, 'update'])
        ->name('admin.ujian.update');

    Route::delete('/admin/ujian/{id}', [AdminUjianController::class, 'destroy'])
        ->name('admin.ujian.destroy');

    /*
    |--------------------------------------------------------------------------
    | HASIL UJIAN ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/hasil-ujian', [AdminHasilUjianController::class, 'index'])
        ->name('admin.hasil.index');

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD GURU
    |--------------------------------------------------------------------------
    */

    Route::get('/guru/dashboard', [DashboardController::class, 'guru'])
        ->name('guru.dashboard');

    /*
    |--------------------------------------------------------------------------
    | DATA SISWA GURU
    |--------------------------------------------------------------------------
    */

    Route::get('/guru/siswa', [GuruController::class, 'indexSiswa'])
        ->name('guru.siswa');

    Route::get('/guru/siswa/create', [GuruController::class, 'createSiswa'])
        ->name('guru.siswa.create');

    Route::post('/guru/siswa', [GuruController::class, 'storeSiswa'])
        ->name('guru.siswa.store');

    Route::get('/guru/siswa/{id}/edit', [GuruController::class, 'editSiswa'])
        ->name('guru.siswa.edit');

    Route::put('/guru/siswa/{id}', [GuruController::class, 'updateSiswa'])
        ->name('guru.siswa.update');

    Route::delete('/guru/siswa/{id}', [GuruController::class, 'destroySiswa'])
        ->name('guru.siswa.destroy');

    /*
    |--------------------------------------------------------------------------
    | DATA MAPEL GURU
    |--------------------------------------------------------------------------
    */

    Route::get('/guru/mapel', [GuruController::class, 'indexMapel'])
        ->name('guru.mapel');

    /*
    |--------------------------------------------------------------------------
    | DATA UJIAN GURU
    |--------------------------------------------------------------------------
    */

    Route::get('/guru/ujian', [GuruController::class, 'indexUjian'])
        ->name('guru.ujian');

    /*
    |--------------------------------------------------------------------------
    | HASIL UJIAN GURU
    |--------------------------------------------------------------------------
    */

    Route::get('/guru/hasil', [GuruController::class, 'indexHasil'])
        ->name('guru.hasil');

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD SISWA
    |--------------------------------------------------------------------------
    */

    Route::get('/siswa/dashboard', [DashboardController::class, 'siswa'])
        ->name('siswa.dashboard');

});

/*
|--------------------------------------------------------------------------
| DASHBOARD PLATFORM
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/platform/dashboard', [PlatformAuthController::class, 'dashboard'])
        ->name('platform.dashboard');

    Route::post('/platform/logout', [PlatformAuthController::class, 'logout'])
        ->name('platform.logout');

});
