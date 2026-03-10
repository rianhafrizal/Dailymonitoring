<?php
// app/Http/Controllers/Dashboard/ForemanDashboardController.php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\DailyTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ForemanDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:foreman');
    }

    public function index()
    {
        $user = Auth::user();

        // Ambil SEMUA target hari ini dengan informasi constraint
        $todayTargets = $this->getTodayTargetsWithDetails($user->id);

        // Hitung statistik untuk hari ini
        $todayStats = [
            'total' => count($todayTargets),
            'reported' => count(array_filter($todayTargets, fn($t) => $t->has_report)),
            'pending' => count(array_filter($todayTargets, fn($t) => !$t->has_report && $t->active_constraints == 0)),
            'with_constraints' => count(array_filter($todayTargets, fn($t) => $t->active_constraints > 0)),
            'resolved_constraints' => count(array_filter($todayTargets, fn($t) => ($t->has_resolved_constraints ?? false) > 0)),
            'critical' => count(array_filter($todayTargets, fn($t) => $t->critical_constraints > 0)),
            'total_progress' => collect($todayTargets)->avg('progress_percent') ?? 0
        ];

        $upcomingTargets = $this->getUpcomingTargets($user->id);
        $recentReports = $this->getRecentReports($user->id);
        $statistics = $this->getStatistics($user->id);
        $recentConstraints = $this->getRecentConstraints($user->id);

        // Ambil riwayat constraint yang sudah resolved (untuk ditampilkan terpisah)
        $resolvedConstraints = $this->getResolvedConstraints($user->id);

        return view('dashboard.foreman', compact(
            'todayTargets',
            'todayStats',
            'upcomingTargets',
            'recentReports',
            'statistics',
            'recentConstraints',
            'resolvedConstraints'
        ));
    }

    private function getResolvedConstraints($foremanId, $limit = 5)
    {
        return DB::select("
            SELECT 
                c.*,
                a.name as activity_name,
                a.code as activity_code,
                dt.target_date,
                u.name as resolved_by_name,
                DATEDIFF(c.resolved_at, c.created_at) as resolution_days
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            LEFT JOIN users u ON c.resolved_by = u.id
            WHERE dt.foreman_id = ? AND c.status = 'resolved'
            ORDER BY c.resolved_at DESC
            LIMIT ?
        ", [$foremanId, $limit]);
    }

    /**
     * Get today's targets with constraint details
     */
    private function getTodayTargetsWithDetails($foremanId)
    {
        return DB::select("
            SELECT 
                dt.*,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                ) as active_constraints,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status = 'resolved'
                ) as has_resolved_constraints,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status = 'open' AND severity = 'critical'
                ) as critical_constraints,
                (
                    SELECT GROUP_CONCAT(
                        CONCAT(category, ':', severity) 
                        SEPARATOR '|'
                    ) FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                ) as constraint_info,
                (
                    SELECT category FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                    ORDER BY 
                        CASE severity 
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'medium' THEN 3
                            WHEN 'low' THEN 4
                        END
                    LIMIT 1
                ) as constraint_category,
                (
                    SELECT severity FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                    ORDER BY 
                        CASE severity 
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'medium' THEN 3
                            WHEN 'low' THEN 4
                        END
                    LIMIT 1
                ) as constraint_severity
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.foreman_id = ? AND dt.target_date = CURDATE()
            ORDER BY 
                CASE 
                    WHEN dt.status = 'blocked' THEN 1
                    WHEN dt.status = 'delayed' THEN 2
                    WHEN dt.status = 'pending' THEN 3
                    WHEN dt.status = 'in_progress' THEN 4
                    WHEN dt.status = 'completed' THEN 5
                    ELSE 6
                END,
                a.code
        ", [$foremanId]);
    }

    private function getUpcomingTargets($foremanId)
    {
        return DB::select("
            SELECT 
                dt.*,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                DATEDIFF(dt.target_date, CURDATE()) as days_left
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE dt.foreman_id = ? 
                AND dt.target_date > CURDATE()
                AND dt.target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND dt.status != 'completed'
            ORDER BY dt.target_date
        ", [$foremanId]);
    }

    private function getRecentReports($foremanId)
    {
        return DB::select("
            SELECT 
                dt.id as target_id,
                da.id as actual_id,
                dt.target_date,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                da.actual_qty,
                dt.planned_qty,
                da.progress_percent,
                CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (da.actual_qty / dt.planned_qty) * 100
                    ELSE 0 
                END as achievement
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ?
            ORDER BY dt.target_date DESC
            LIMIT 10
        ", [$foremanId]);
    }

    // app/Http/Controllers/Dashboard/ForemanDashboardController.php

    private function getStatistics($foremanId)
    {
        $stats = DB::selectOne("
        SELECT 
            COUNT(DISTINCT dt.id) as total_targets_30days,
            COUNT(DISTINCT da.id) as total_reports_30days,
            COUNT(DISTINCT CASE WHEN dt.status = 'completed' THEN dt.id END) as completed_targets,
            COUNT(DISTINCT CASE WHEN dt.status = 'delayed' THEN dt.id END) as delayed_targets,
            COUNT(DISTINCT CASE WHEN dt.status = 'blocked' THEN dt.id END) as blocked_targets,
            COALESCE(AVG(CASE 
                WHEN dt.planned_qty > 0 
                THEN (da.actual_qty / dt.planned_qty) * 100 
                ELSE NULL 
            END), 0) as avg_achievement,
            COUNT(DISTINCT c.id) as total_constraints,
            COUNT(DISTINCT CASE WHEN c.status IN ('open', 'in_progress') THEN c.id END) as open_constraints,
            COUNT(DISTINCT CASE WHEN c.status = 'resolved' THEN c.id END) as resolved_constraints,
            COUNT(DISTINCT CASE WHEN c.status IN ('open', 'in_progress') AND c.severity = 'critical' THEN c.id END) as critical_constraints,
            COUNT(DISTINCT CASE WHEN c.status IN ('open', 'in_progress') AND c.severity = 'high' THEN c.id END) as high_constraints
        FROM daily_targets dt
        LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
        LEFT JOIN constraints c ON dt.id = c.daily_target_id
        WHERE dt.foreman_id = ? 
            AND dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ", [$foremanId]);

        // Hitung persentase resolved
        if ($stats) {
            $stats->resolved_percentage = ($stats->total_constraints > 0)
                ? round(($stats->resolved_constraints / $stats->total_constraints) * 100, 1)
                : 0;
        }

        return $stats;
    }

    private function getRecentConstraints($foremanId)
    {
        return DB::select("
            SELECT 
                c.*,
                a.name as activity_name,
                a.code as activity_code,
                dt.target_date,
                DATEDIFF(CURDATE(), c.created_at) as days_open
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ? AND c.status != 'resolved'
            ORDER BY 
                CASE c.severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                c.created_at DESC
            LIMIT 10
        ", [$foremanId]);
    }
}
