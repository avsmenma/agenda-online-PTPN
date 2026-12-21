<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OperatorDocumentController;
use App\Http\Controllers\Api\V1\OperatorReportImportController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Desktop API Routes (/api/v1/*)
|--------------------------------------------------------------------------
| Stateless JSON API for Agenda Online PTPN Desktop Client (Tauri v2).
| Routing Safety Rules strictly enforced:
|   1. Static routes registered BEFORE dynamic {dokumen} routes.
|   2. Every dynamic parameter constrained with ->whereNumber().
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public health check for Desktop connection monitor
    Route::get('/health', static fn () => response()->json([
        'success' => true,
        'app' => config('app.name', 'Agenda Online PTPN'),
        'api_version' => '1.0',
        'server_time' => now()->toIso8601String(),
    ]))->name('health');

    // Authentication & 2FA Verification (public, rate-limited)
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login');
        Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor'])
            ->middleware('throttle:5,1')
            ->name('2fa.verify');
        Route::post('/2fa/recovery', [AuthController::class, 'verifyRecoveryCode'])
            ->middleware('throttle:5,1')
            ->name('2fa.recovery');
        Route::post('/2fa/reset-request', [AuthController::class, 'requestTwoFactorReset'])
            ->middleware('throttle:3,60')
            ->name('2fa.reset-request');

        Route::middleware('desktop.auth:operator')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    // Operator Desktop Module (strict token + Operator role gate)
    Route::middleware('desktop.auth:operator')->group(function (): void {
        Route::prefix('operator')->name('operator.')->group(function (): void {
            Route::get('/meta', [OperatorDocumentController::class, 'meta'])->name('meta');
            Route::get('/dashboard', [OperatorDocumentController::class, 'dashboard'])->name('dashboard');
            Route::get('/export-data', [OperatorDocumentController::class, 'exportData'])->name('export-data');
            Route::put('/preferences/columns', [OperatorDocumentController::class, 'saveColumnPreferences'])->name('preferences.columns');

            Route::get('/rekapan', [OperatorReportImportController::class, 'rekapan'])->name('rekapan');
            Route::get('/analytics', [OperatorReportImportController::class, 'analytics'])->name('analytics');
            Route::post('/import/validate', [OperatorReportImportController::class, 'validateImport'])->name('import.validate');
            Route::post('/import/execute', [OperatorReportImportController::class, 'executeImport'])->name('import.execute');

            // Static document routes BEFORE dynamic {dokumen} routes
            Route::get('/documents', [OperatorDocumentController::class, 'index'])->name('documents.index');
            Route::get('/documents/sync', [OperatorDocumentController::class, 'sync'])->name('documents.sync');
            Route::get('/documents/active-ids', [OperatorDocumentController::class, 'activeIds'])->name('documents.active-ids');
            Route::post('/documents', [OperatorDocumentController::class, 'store'])->name('documents.store');
            Route::post('/documents/bulk-send', [OperatorDocumentController::class, 'bulkSendToVerifikasi'])->name('documents.bulk-send');

            Route::patch('/documents/{dokumen}', [OperatorDocumentController::class, 'updateField'])
                ->whereNumber('dokumen')
                ->name('documents.update-field');
            Route::delete('/documents/{dokumen}', [OperatorDocumentController::class, 'destroy'])
                ->whereNumber('dokumen')
                ->name('documents.destroy');
            Route::patch('/documents/{dokumen}/handler', [OperatorDocumentController::class, 'updateHandler'])
                ->whereNumber('dokumen')
                ->name('documents.handler');
        });

        // Profile & 2FA Management
        Route::prefix('profile')->name('profile.')->group(function (): void {
            Route::get('/', [ProfileController::class, 'show'])->name('show');
            Route::put('/', [ProfileController::class, 'update'])->name('update');
            Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
            Route::post('/photo', [ProfileController::class, 'uploadPhoto'])->name('photo.upload');
            Route::delete('/photo', [ProfileController::class, 'deletePhoto'])->name('photo.delete');

            Route::post('/2fa/setup', [ProfileController::class, 'setupTwoFactor'])->name('2fa.setup');
            Route::post('/2fa/enable', [ProfileController::class, 'enableTwoFactor'])->name('2fa.enable');
            Route::post('/2fa/disable', [ProfileController::class, 'disableTwoFactor'])->name('2fa.disable');
            Route::post('/2fa/recovery-codes', [ProfileController::class, 'regenerateRecoveryCodes'])->name('2fa.recovery-codes');
        });
    });
});
