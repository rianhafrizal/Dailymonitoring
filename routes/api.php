<?php
// routes/api.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SimpleAuthController;
use App\Http\Controllers\Api\SimpleForemanController;

// Public routes
Route::post('/login', [SimpleAuthController::class, 'login']);

// Protected routes - simple.api middleware
Route::middleware(['simple.api'])->group(function () {

    // Auth
    Route::post('/logout', [SimpleAuthController::class, 'logout']);
    Route::get('/me', [SimpleAuthController::class, 'me']);

    // Foreman Dashboard
    Route::get('/foreman/dashboard', [SimpleForemanController::class, 'dashboard']);

    // Targets
    Route::get('/foreman/targets/today', [SimpleForemanController::class, 'getTodayTargets']);
    Route::get('/foreman/targets/upcoming', [SimpleForemanController::class, 'getUpcomingTargets']);
    Route::get('/foreman/targets/{id}', [SimpleForemanController::class, 'getTargetDetail']);

    // Reports
    Route::post('/foreman/reports', [SimpleForemanController::class, 'storeReport']);
    Route::get('/foreman/reports', [SimpleForemanController::class, 'getReports']);
    Route::get('/foreman/reports/{id}', [SimpleForemanController::class, 'getReportDetail']);
    Route::put('/foreman/reports/{id}', [SimpleForemanController::class, 'updateReport']);
    Route::delete('/foreman/reports/{id}', [SimpleForemanController::class, 'deleteReport']);

    // Photos
    Route::post('/foreman/reports/{id}/photos', [SimpleForemanController::class, 'uploadPhotos']);

    // Constraints
    Route::post('/foreman/constraints', [SimpleForemanController::class, 'storeConstraint']);
    Route::get('/foreman/constraints', [SimpleForemanController::class, 'getConstraints']);
    Route::get('/foreman/constraints/{id}', [SimpleForemanController::class, 'getConstraintDetail']);
});
