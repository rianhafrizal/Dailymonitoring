<?php
// routes/web.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\ForemanDashboardController;
use App\Http\Controllers\Dashboard\SchedulerDashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\DailyTargetController;
use App\Http\Controllers\DailyActualController;
use App\Http\Controllers\ConstraintController;
use App\Http\Controllers\ExportImportController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LpsController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\UserController;

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/', function () {
        return redirect('/dashboard');
    });

    Route::get('/dashboard/realtime', [AdminDashboardController::class, 'getRealtimeData'])
        ->name('dashboard.realtime');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{role}', [UserController::class, 'byRole'])->name('users.by-role');


    // Dashboard routes based on role
    Route::get('/dashboard', function () {
        $user = Auth::user();

        switch ($user->role) {
            case 'admin':
                return app(AdminDashboardController::class)->index();
            case 'foreman':
                return app(ForemanDashboardController::class)->index();
            case 'scheduler':
                return app(SchedulerDashboardController::class)->index();
            case 'engineer':
                return app(AdminDashboardController::class)->index();
            default:
                return app(AdminDashboardController::class)->index();
        }
    })->name('dashboard');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // === URUTAN PENTING: Custom routes dulu, baru resource ===

    // 1. Custom routes untuk create dengan parameter
    Route::get('/daily-actuals/create/{targetId}', [DailyActualController::class, 'create'])->name('daily-actuals.create-from-target');
    Route::get('/constraints/create/{targetId}', [ConstraintController::class, 'create'])->name('constraints.create-from-target');
    Route::get('/constraints/{id}/resolve', [ConstraintController::class, 'resolve'])->name('constraints.resolve');
    Route::post('/constraints/{id}/mark-resolved', [ConstraintController::class, 'markResolved'])->name('constraints.mark-resolved');

    Route::get('daily-targets/search', [DailyTargetController::class, 'search'])->name('daily-targets.search');
    Route::get('daily-targets/create/{targetId}', [DailyTargetController::class, 'createFromTarget'])->name('daily-targets.create-from-target');
    Route::get('/activities/generate-code/{projectId}', [ActivityController::class, 'generateCode'])->name('activities.generate-code');

    Route::get('/constraints/create/{targetId}', [ConstraintController::class, 'createFromTarget'])
        ->name('constraints.create-from-target');

    // Route untuk resolve constraint
    Route::get('/constraints/{id}/resolve', [ConstraintController::class, 'resolve'])
        ->name('constraints.resolve');

    Route::post('/constraints/{id}/mark-resolved', [ConstraintController::class, 'markResolved'])
        ->name('constraints.mark-resolved');

    Route::get('/constraints/{id}', [ConstraintController::class, 'show'])->name('constraints.show');

    // 2. Resource routes - exclude 'create' karena sudah ada custom
    Route::resource('projects', ProjectController::class);
    Route::resource('activities', ActivityController::class);
    Route::resource('daily-targets', DailyTargetController::class);
    Route::resource('daily-actuals', DailyActualController::class)->except(['create']); // <-- exclude create
    Route::resource('constraints', ConstraintController::class)->except(['create']); // <-- exclude create



    // LPS Module Routes
    Route::prefix('lps')->name('lps.')->group(function () {
        Route::get('/weekly-workplan', [LpsController::class, 'weeklyWorkplan'])->name('weekly-workplan');
        Route::post('/calculate-ppc', [LpsController::class, 'calculatePPC'])->name('calculate-ppc');
        Route::get('/analysis/{project}', [LpsController::class, 'analysis'])->name('analysis');
    });

    // Export/Import Routes
    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/daily-report', [ExportImportController::class, 'exportDailyReport'])->name('daily');
        Route::get('/project-progress/{projectId}', [ExportImportController::class, 'exportProjectProgress'])->name('progress');
        Route::get('/template', [ExportImportController::class, 'exportTemplate'])->name('template');

        // NEW: Weekly export routes
        Route::get('/weekly', [ExportImportController::class, 'exportWeekly'])->name('weekly');
        Route::get('/weekly-pdf', [ExportImportController::class, 'exportWeeklyPDF'])->name('weekly-pdf');
    });

    Route::get('/import/form', [ExportImportController::class, 'showImportForm'])->name('import.form');
    Route::post('/import/daily-target', [ExportImportController::class, 'importDailyTarget'])->name('import.daily-target');

    // PDF Routes
    Route::post('/pdf/generate', [ExportImportController::class, 'generatePDF'])->name('pdf.generate');
});

Route::middleware(['auth', 'role:admin'])->prefix('logs')->name('logs.')->group(function () {
    Route::get('/', [LogController::class, 'index'])->name('index');
    Route::get('/errors', [LogController::class, 'errors'])->name('errors');
    Route::get('/{id}', [LogController::class, 'show'])->name('show');
    Route::get('/user/{userId}', [LogController::class, 'userLogs'])->name('user');
});

// Test Routes
Route::get('/db-test', function () {
    try {
        DB::connection()->getPdo();
        $count = DB::table('users')->count();
        return response()->json([
            'status' => 'Database Connected!',
            'database' => DB::connection()->getDatabaseName(),
            'users_count' => $count
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'Database Connection Failed!',
            'error' => $e->getMessage()
        ], 500);
    }
});
