<?php
// app/Http/Controllers/Api/ForemanDashboardController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Traits\ValidatesApiRequests;
use App\Models\DailyTarget;
use App\Models\DailyActual;
use App\Models\Constraint;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForemanDashboardController extends Controller
{
    use ValidatesApiRequests;
    public function __construct()
    {
        //  $this->middleware('auth:sanctum');
    }

    /**
     * Get dashboard data for foreman
     */

    public function tess(Request $request)
    {
        $user = Auth::user();

        return ApiResponse::success([
            'message' => "Welcome to Foreman Dashboard, {$user->name}!"
        ]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        return ApiResponse::success([
            'message' => "Welcome to Foreman Dashboard, {$user->name}!"
        ]);
        // Validasi role
        $roleError = $this->validateRole($user, ['foreman']);
        if ($roleError) {
            return $roleError;
        }

        try {
            $todayTargets = DailyTarget::getTodayTargetsForForeman($user->id);
            $upcomingTargets = DailyTarget::getUpcomingTargetsForForeman($user->id);
            $recentReports = DailyActual::getRecentReportsForForeman($user->id);
            $targetStats = DailyTarget::getStatisticsForForeman($user->id);
            $constraintStats = Constraint::getStatisticsForForeman($user->id);
            $activeConstraints = Constraint::getActiveForForeman($user->id);
            $resolvedConstraints = Constraint::getResolvedForForeman($user->id);

            $statistics = [
                'total_targets_30days' => (int) ($targetStats->total_targets_30days ?? 0),
                'total_reports_30days' => (int) ($targetStats->total_reports_30days ?? 0),
                'completed_targets' => (int) ($targetStats->completed_targets ?? 0),
                'delayed_targets' => (int) ($targetStats->delayed_targets ?? 0),
                'blocked_targets' => (int) ($targetStats->blocked_targets ?? 0),
                'avg_achievement' => round((float) ($targetStats->avg_achievement ?? 0), 1),
                'total_constraints' => (int) ($constraintStats->total_constraints ?? 0),
                'open_constraints' => (int) ($constraintStats->open_constraints ?? 0),
                'resolved_constraints' => (int) ($constraintStats->resolved_constraints ?? 0),
                'critical_constraints' => (int) ($constraintStats->critical_constraints ?? 0)
            ];

            $todaySummary = [
                'total_targets' => count($todayTargets),
                'reported' => count(array_filter($todayTargets, fn($t) => $t->has_report)),
                'with_constraints' => count(array_filter($todayTargets, fn($t) => $t->active_constraints > 0)),
                'critical' => count(array_filter($todayTargets, fn($t) => $t->critical_constraints > 0))
            ];

            ActivityLog::info('api', 'dashboard_view', "Foreman {$user->name} viewed dashboard", [
                'user_id' => $user->id,
                'device' => $request->header('User-Agent')
            ]);

            return ApiResponse::success([
                'statistics' => $statistics,
                'today_summary' => $todaySummary,
                'today_targets' => $todayTargets,
                'upcoming_targets' => $upcomingTargets,
                'recent_reports' => $recentReports,
                'active_constraints' => $activeConstraints,
                'resolved_constraints' => $resolvedConstraints,
                'server_time' => now()->toDateTimeString(),
                'date' => date('Y-m-d')
            ]);
        } catch (\Exception $e) {
            ActivityLog::error('api', 'dashboard_error', $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);

            return ApiResponse::error(
                'Failed to retrieve dashboard data',
                'DASHBOARD_ERROR',
                500,
                ['debug' => $e->getMessage()]
            );
        }
    }

    /**
     * Get simplified summary for mobile widget
     */
    public function getTodaySummary(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'foreman') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $todayTargets = DailyTarget::getTodayTargetsForForeman($user->id);

        return response()->json([
            'success' => true,
            'data' => [
                'total_targets' => count($todayTargets),
                'reported' => count(array_filter($todayTargets, fn($t) => $t->has_report)),
                'pending' => count(array_filter($todayTargets, fn($t) => !$t->has_report && $t->active_constraints == 0)),
                'with_constraints' => count(array_filter($todayTargets, fn($t) => $t->active_constraints > 0)),
                'critical' => count(array_filter($todayTargets, fn($t) => $t->critical_constraints > 0))
            ]
        ]);
    }
}
