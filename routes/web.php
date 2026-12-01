<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ReportingPeriodController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\OutputDiscussionController;
use App\Http\Controllers\OfficialOutputProgressController;
use App\Http\Controllers\OutputController;
use App\Http\Controllers\ProgressReportController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SupportingEvidenceController;
use App\Http\Controllers\Auth\PasswordResetController;

Route::redirect('/', '/login');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth', 'active'])
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/change-password', [AuthenticatedSessionController::class, 'editPassword'])->name('password.change');
    Route::post('/change-password', [AuthenticatedSessionController::class, 'updatePassword'])->name('password.change.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/informasi', InformationController::class)->name('informasi');
    Route::get('/informasi/perpres-41-2026', [InformationController::class, 'downloadPerpres'])->name('informasi.perpres-pdf');
    Route::post('/informasi/announcements', [InformationController::class, 'storeAnnouncement'])
        ->middleware('admin')
        ->name('informasi.announcements.store');
    Route::get('/informasi/announcements/{announcement}/download', [InformationController::class, 'downloadAnnouncement'])
        ->name('informasi.announcements.download');
    Route::delete('/informasi/announcements/{announcement}', [InformationController::class, 'destroyAnnouncement'])
        ->middleware('admin')
        ->name('informasi.announcements.destroy');
    Route::get('/monev', [MonitoringController::class, 'index'])->name('monev');
    Route::get('/monev/export', [MonitoringController::class, 'export'])->name('monev.export');
    Route::get('/rekap', RekapController::class)->name('rekap');
    Route::get('/rekap/export', [RekapController::class, 'export'])->name('rekap.export');
    Route::get('/outputs/{output}', [OutputController::class, 'show'])->name('outputs.show');
    Route::post('/outputs/{output}/discussion', [OutputDiscussionController::class, 'store'])
        ->name('outputs.discussion.store');
    Route::get('/output-discussions/{discussion}/download', [OutputDiscussionController::class, 'download'])
        ->name('outputs.discussion.download');
    Route::delete('/output-discussions/{discussion}', [OutputDiscussionController::class, 'destroy'])
        ->name('outputs.discussion.destroy');
    Route::post('/outputs/{output}/reports', [ProgressReportController::class, 'store'])
        ->name('outputs.reports.store');
    Route::post('/reports/{report}/review/{decision}', [ProgressReportController::class, 'review'])
        ->middleware('admin')
        ->name('reports.review');
    Route::post('/reports/{report}/internal-review', [ProgressReportController::class, 'internalReview'])
        ->name('reports.internal-review');
    Route::post('/outputs/{output}/periods/{period}/official-progress', [OfficialOutputProgressController::class, 'store'])
        ->middleware('admin')
        ->name('outputs.official-progress.store');
    Route::post('/outputs/{output}/evidence', [SupportingEvidenceController::class, 'storeForOutput'])
        ->name('outputs.evidence.store');
    Route::post('/reports/{report}/evidence', [SupportingEvidenceController::class, 'store'])
        ->name('reports.evidence.store');
    Route::get('/evidence/{evidence}/download', [SupportingEvidenceController::class, 'download'])
        ->name('evidence.download');
    Route::delete('/evidence/{evidence}', [SupportingEvidenceController::class, 'destroy'])
        ->name('evidence.destroy');

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/periods', [ReportingPeriodController::class, 'index'])->name('periods');
        Route::post('/periods', [ReportingPeriodController::class, 'store'])->name('periods.store');
        Route::post('/periods/{period}/toggle', [ReportingPeriodController::class, 'toggle'])->name('periods.toggle');
        Route::delete('/periods/{period}', [ReportingPeriodController::class, 'destroy'])->name('periods.destroy');
        Route::post('/periods/{period}/bulk-schedule', [ReportingPeriodController::class, 'bulkSchedule'])
            ->name('periods.bulk-schedule');
        Route::post('/periods/{period}/outputs/{output}/schedule', [ReportingPeriodController::class, 'schedule'])
            ->name('periods.schedule');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::post('/users/sync-responsible', [UserManagementController::class, 'syncResponsibleInstitutions'])
            ->name('users.sync-responsible');
        Route::post('/users/{user}/toggle', [UserManagementController::class, 'toggle'])->name('users.toggle');
        Route::post('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])
            ->name('users.reset-password');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
    });
});
