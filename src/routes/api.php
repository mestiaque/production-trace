<?php

use Illuminate\Support\Facades\Route;
use ME\ProductionTrace\Http\Controllers\Api\TrcScanApiController;

/**
 * work/prompt2.md §6 Module 15 — handheld/PWA scan API, Sanctum token
 * auth. Loaded via ProductionTraceServiceProvider::boot() the same way
 * routes/web.php is, mirroring the sibling Hr package's api.php pattern
 * (a package-owned routes/api.php explicitly wrapped in its own
 * prefix/middleware — Laravel's default api routing pipeline only
 * auto-wraps the host app's own routes/api.php, not package-loaded files).
 */
Route::prefix('api/production-trace')
    ->middleware(['auth:sanctum'])
    ->name('tracing.api.')
    ->group(function () {
        Route::post('scan', [TrcScanApiController::class, 'scan'])->name('scan');
    });
