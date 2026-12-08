<?php

use App\Http\Controllers\Api\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Api\Admin\ApplicantController;
use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ExaminationController;
use App\Http\Controllers\Api\Admin\ExaminationResultController;
use App\Http\Controllers\Api\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PublicAnnouncementController;
use App\Http\Controllers\Api\PublicProgramController;
use App\Http\Controllers\Api\ResultVerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Infrastructure & Health Probes (Nginx / Load Balancer / Railway)
|--------------------------------------------------------------------------
*/
Route::get('/ping', [HealthController::class, 'ping'])->name('api.ping');
Route::get('/health', [HealthController::class, 'health'])->name('api.health');

/*
|--------------------------------------------------------------------------
| Public Portal Endpoints
|--------------------------------------------------------------------------
*/
Route::post('/results/check', [ResultVerificationController::class, 'check'])
    ->middleware('throttle:public-results-check')
    ->name('api.results.check');

Route::middleware('throttle:public-api')->group(function (): void {
    Route::get('/announcements', [PublicAnnouncementController::class, 'index'])->name('api.announcements.index');
    Route::get('/announcements/{slug}', [PublicAnnouncementController::class, 'show'])->name('api.announcements.show');
    Route::get('/programs', [PublicProgramController::class, 'index'])->name('api.programs.index');
});

/*
|--------------------------------------------------------------------------
| Administrator Authentication (Stateless Sanctum Bearer Tokens)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('login');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
    });
});

/*
|--------------------------------------------------------------------------
| Administrator Portal Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('api.admin.')
    ->middleware(['auth:sanctum', 'active', 'throttle:admin-api'])
    ->group(function (): void {
        // Dashboard
        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');

        // Applicants
        Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/applicants/{applicant}', [ApplicantController::class, 'show'])->name('applicants.show');
        Route::post('/applicants', [ApplicantController::class, 'store'])->name('applicants.store');
        Route::put('/applicants/{applicant}', [ApplicantController::class, 'update'])->name('applicants.update');
        Route::delete('/applicants/{applicant}', [ApplicantController::class, 'destroy'])
            ->middleware('role:super_admin,admin')
            ->name('applicants.destroy');

        // Examinations
        Route::get('/examinations', [ExaminationController::class, 'index'])->name('examinations.index');
        Route::get('/examinations/{examination}', [ExaminationController::class, 'show'])->name('examinations.show');
        Route::middleware('role:super_admin,admin')->group(function (): void {
            Route::post('/examinations', [ExaminationController::class, 'store'])->name('examinations.store');
            Route::put('/examinations/{examination}', [ExaminationController::class, 'update'])->name('examinations.update');
            Route::patch('/examinations/{examination}/release', [ExaminationController::class, 'release'])->name('examinations.release');
            Route::delete('/examinations/{examination}', [ExaminationController::class, 'destroy'])->name('examinations.destroy');
        });

        // Programs
        Route::get('/programs', [AdminProgramController::class, 'index'])->name('programs.index');
        Route::get('/programs/{program}', [AdminProgramController::class, 'show'])->name('programs.show');
        Route::middleware('role:super_admin,admin')->group(function (): void {
            Route::post('/programs', [AdminProgramController::class, 'store'])->name('programs.store');
            Route::put('/programs/{program}', [AdminProgramController::class, 'update'])->name('programs.update');
            Route::delete('/programs/{program}', [AdminProgramController::class, 'destroy'])->name('programs.destroy');
        });

        // Examination Results & CSV Bulk Import
        Route::get('/results', [ExaminationResultController::class, 'index'])->name('results.index');
        Route::get('/results/imports', [ExaminationResultController::class, 'imports'])->name('results.imports');
        Route::post('/results/import', [ExaminationResultController::class, 'import'])
            ->middleware('throttle:admin-import')
            ->name('results.import');
        Route::get('/results/{result}', [ExaminationResultController::class, 'show'])->name('results.show');
        Route::post('/results', [ExaminationResultController::class, 'store'])->name('results.store');
        Route::put('/results/{result}', [ExaminationResultController::class, 'update'])->name('results.update');
        Route::delete('/results/{result}', [ExaminationResultController::class, 'destroy'])
            ->middleware('role:super_admin,admin')
            ->name('results.destroy');

        // Announcements
        Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/{announcement}', [AdminAnnouncementController::class, 'show'])->name('announcements.show');
        Route::middleware('role:super_admin,admin')->group(function (): void {
            Route::post('/announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('/announcements/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update');
            Route::patch('/announcements/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])->name('announcements.publish');
            Route::patch('/announcements/{announcement}/unpublish', [AdminAnnouncementController::class, 'unpublish'])->name('announcements.unpublish');
            Route::delete('/announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');
        });

        // Audit Logs (read-only)
        Route::middleware('role:super_admin,admin')->group(function (): void {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
        });

        // Admin Users (super_admin only)
        Route::middleware('role:super_admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });
    });
