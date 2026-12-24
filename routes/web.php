<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AttemptController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\PlatformAuthController;
use App\Http\Controllers\TenantAuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Landing page
Route::get('/', function () {
    return view('welcome');
})->name('landing');

// Health check: liveness & readiness
Route::get('/health/ready', function () {
    $dbOk = true;

    try {
        DB::select('SELECT 1');
    } catch (\Throwable) {
        $dbOk = false;
    }

    $scannerOk = true;

    if (config('exams.clamav_enabled', false)) {
        $sock = @stream_socket_client(
            'unix://' . config('exams.clamav_socket'),
            $errno,
            $errstr,
            2
        );

        if (! $sock) {
            $scannerOk = false;
        } else {
            fclose($sock);
        }
    }

    return response()->json([
        'status' => $dbOk ? 'ok' : 'degraded',
        'database' => $dbOk ? 'ok' : 'error',
        'upload_scanner' => $scannerOk
            ? (config('exams.clamav_enabled') ? 'ok' : 'disabled_nonprod')
            : 'unavailable',
    ], $dbOk ? 200 : 503);
})->name('health.ready');

// ================================================================
// PLATFORM ADMIN
// ================================================================

Route::prefix('platform')->name('platform.')->group(function () {

    Route::get('/login', [PlatformAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [PlatformAuthController::class, 'login'])
        ->middleware('throttle:login-platform')
        ->name('login.process');

    // Autentikasi Platform Admin dan TOTP
    Route::middleware('platform.auth:false')->group(function () {

        Route::get('/totp/enroll', [PlatformAuthController::class, 'showTotpEnroll'])
            ->name('totp.enroll');

        Route::post('/totp/enroll', [PlatformAuthController::class, 'confirmTotpEnroll'])
            ->name('totp.confirm');

        Route::post('/logout', [PlatformAuthController::class, 'logout'])
            ->name('logout');
    });

    // Halaman yang hanya dapat diakses Platform Admin terautentikasi
    Route::middleware('platform.auth:true')->group(function () {

        Route::get('/dashboard', [PlatformAuthController::class, 'dashboard'])
            ->name('dashboard');

        // Pengelolaan lembaga
        Route::get('/tenants', [PlatformAuthController::class, 'indexTenants'])
            ->name('tenants.index');

        Route::get('/tenants/create', [PlatformAuthController::class, 'createTenant'])
            ->name('tenants.create');

        Route::post('/tenants', [PlatformAuthController::class, 'storeTenant'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.store');

        Route::get('/tenants/{tenant}', [PlatformAuthController::class, 'showTenant'])
            ->name('tenants.show');

        Route::post('/tenants/{tenant}/deactivate', [PlatformAuthController::class, 'deactivateTenant'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.deactivate');

        Route::post('/tenants/{tenant}/activate', [PlatformAuthController::class, 'activateTenant'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.activate');

        Route::put('/tenants/{tenant}/quota', [PlatformAuthController::class, 'adjustQuota'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.quota');

        // Reset sandi sementara administrator lembaga
        Route::post('/tenants/{tenant}/reset-admin-password', [PlatformAuthController::class, 'resetTenantAdminPassword'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.reset-admin-password');

        // Reset username administrator lembaga
        // Hanya dapat dilakukan oleh Platform Admin
        Route::post('/tenants/{tenant}/reset-admin-username', [PlatformAuthController::class, 'resetTenantAdminUsername'])
            ->middleware('throttle:admin-actions')
            ->name('tenants.reset-admin-username');

        // Ganti sandi Platform Admin
        Route::put('/password', [PlatformAuthController::class, 'updatePassword'])
            ->name('password.update');
    });
});

// ================================================================
// TENANT ROUTES
// URL: /l/{slug}/...
// ================================================================

Route::prefix('l/{slug}')->name('tenant.')->group(function () {

    // Login tenant
    Route::middleware('tenant.session:false')->group(function () {

        Route::get('/login', [TenantAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [TenantAuthController::class, 'login'])
            ->middleware('throttle:login-tenant')
            ->name('login.process');
    });

    // Sesi tenant terautentikasi
    Route::middleware('tenant.session:true')->group(function () {

        Route::post('/logout', [TenantAuthController::class, 'logout'])
            ->name('logout');

        Route::get('/password', [TenantAuthController::class, 'showChangePassword'])
            ->name('password.edit');

        Route::put('/password', [TenantAuthController::class, 'updatePassword'])
            ->name('password.update');
    });

    // Sesi tenant dengan sandi permanen
    Route::middleware(['tenant.session:true', 'password.changed'])->group(function () {

        Route::get('/', [ExamController::class, 'home'])
            ->name('home');

        // Admin: Users
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserController::class, 'store'])
            ->middleware('throttle:admin-actions')
            ->name('users.store');

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('throttle:admin-actions')
            ->name('users.update');

        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->middleware('throttle:admin-actions')
            ->name('users.reset-password');

        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
            ->middleware('throttle:admin-actions')
            ->name('users.toggle-active');

        // Admin: Groups & CSV Participant Import
        Route::get('/groups', [GroupController::class, 'index'])
            ->name('groups.index');

        Route::post('/groups', [GroupController::class, 'store'])
            ->middleware('throttle:admin-actions')
            ->name('groups.store');

        Route::get('/groups/{group}', [GroupController::class, 'show'])
            ->name('groups.show');

        Route::post('/groups/{group}/members', [GroupController::class, 'addMember'])
            ->name('groups.members.add');

        Route::delete('/groups/{group}/members/{student}', [GroupController::class, 'removeMember'])
            ->name('groups.members.remove');

        Route::post('/groups/{group}/toggle-archive', [GroupController::class, 'toggleArchive'])
            ->name('groups.toggle-archive');

        Route::get('/import-participants', [GroupController::class, 'showImport'])
            ->name('import.show');

        Route::post('/import-participants/preview', [GroupController::class, 'previewImport'])
            ->name('import.preview');

        Route::post('/import-participants/commit', [GroupController::class, 'commitImport'])
            ->middleware('throttle:admin-actions')
            ->name('import.commit');

        // Staff: Exams CRUD, Questions, Preview, Publish, Cancel, Copy, Archive, Monitor
        Route::get('/exams', [ExamController::class, 'index'])
            ->name('exams.index');

        Route::get('/exams/create', [ExamController::class, 'create'])
            ->name('exams.create');

        Route::post('/exams', [ExamController::class, 'store'])
            ->name('exams.store');

        Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])
            ->name('exams.edit');

        Route::put('/exams/{exam}', [ExamController::class, 'update'])
            ->name('exams.update');

        Route::post('/exams/{exam}/questions', [ExamController::class, 'storeQuestion'])
            ->name('exams.questions.store');

        Route::delete('/exams/{exam}/questions/{question}', [ExamController::class, 'destroyQuestion'])
            ->name('exams.questions.destroy');

        Route::get('/exams/{exam}/preview', [ExamController::class, 'preview'])
            ->name('exams.preview');

        Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])
            ->name('exams.publish');

        Route::post('/exams/{exam}/cancel', [ExamController::class, 'cancel'])
            ->name('exams.cancel');

        Route::post('/exams/{exam}/copy', [ExamController::class, 'copy'])
            ->name('exams.copy');

        Route::post('/exams/{exam}/toggle-archive', [ExamController::class, 'toggleArchive'])
            ->name('exams.toggle-archive');

        Route::get('/exams/{exam}/monitor', [ExamController::class, 'monitor'])
            ->name('exams.monitor');

        Route::get('/exams/{exam}/monitor/data', [ExamController::class, 'monitorData'])
            ->name('exams.monitor.data');

        // Grading, Results Release/Withdraw, CSV Export, Audit
        Route::get('/exams/{exam}/attempts/{attempt}/grade', [GradingController::class, 'showAttempt'])
            ->name('exams.grade');

        Route::post('/exams/{exam}/attempts/{attempt}/answers/{answer}/grade', [GradingController::class, 'gradeEssay'])
            ->name('exams.grade.essay');

        Route::post('/exams/{exam}/results/release', [GradingController::class, 'release'])
            ->name('exams.results.release');

        Route::post('/exams/{exam}/results/withdraw', [GradingController::class, 'withdraw'])
            ->name('exams.results.withdraw');

        Route::get('/exams/{exam}/export-csv', [GradingController::class, 'exportCsv'])
            ->name('exams.export');

        Route::get('/exams/{exam}/audit', [GradingController::class, 'audit'])
            ->name('exams.audit');

        Route::get('/audit', [GradingController::class, 'audit'])
            ->name('audit');

        // Student Delivery Contract
        Route::get('/exams/{exam}/instructions', [AttemptController::class, 'instructions'])
            ->name('exams.instructions');

        Route::post('/exams/{exam}/start', [AttemptController::class, 'start'])
            ->name('exams.start');

        Route::get('/attempts/{attempt}', [AttemptController::class, 'show'])
            ->middleware('throttle:attempt-read')
            ->name('attempts.show');

        Route::get('/attempts/{attempt}/state', [AttemptController::class, 'state'])
            ->middleware('throttle:attempt-read')
            ->name('attempts.state');

        Route::put('/attempts/{attempt}/answers/{question}', [AttemptController::class, 'saveAnswer'])
            ->middleware('throttle:attempt-save')
            ->name('attempts.answers.save');

        Route::post('/attempts/{attempt}/submit', [AttemptController::class, 'submit'])
            ->name('attempts.submit');

        Route::get('/exams/{exam}/result', [AttemptController::class, 'result'])
            ->name('exams.result');

        // Attachments
        Route::post('/attachments/reservations', [AttachmentController::class, 'reserve'])
            ->middleware('throttle:upload-init')
            ->name('attachments.reserve');

        Route::post('/attachments/{attachment}/upload', [AttachmentController::class, 'upload'])
            ->name('attachments.upload');

        Route::get('/attachments/{attachment}/status', [AttachmentController::class, 'status'])
            ->name('attachments.status');

        Route::match(['GET', 'HEAD'], '/attachments/{attachment}/content', [AttachmentController::class, 'content'])
            ->name('attachments.content');

        Route::delete('/attachments/{attachment}/reservation', [AttachmentController::class, 'cancelReservation'])
            ->name('attachments.cancel');
    });
});
