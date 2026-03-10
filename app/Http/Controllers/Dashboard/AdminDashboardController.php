<?php
// app/Http/Controllers/Dashboard/AdminDashboardController.php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Activity;
use App\Models\Constraint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\WeeklyReport;

class AdminDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,engineer');
    }

    public function index()
    {
        // Ambil data menggunakan model
        $stats = Project::getDashboardStats();
        $recentActivities = Activity::getRecentActivities(20);
        $projectProgress = Project::getProjectProgress();
        $constraintSummary = Constraint::getSummary();
        $foremanPerformance = User::getForemanPerformance(10);
        $activeConstraints = Constraint::getActiveConstraints(5);

        // NEW: Weekly Data - PAKAI MODEL WeeklyReport
        $weeklySummary = WeeklyReport::getSummary();
        $dailyBreakdown = WeeklyReport::getDailyBreakdown();
        $weeklyProjectPerformance = WeeklyReport::getProjectPerformance();
        $weeklyForemanPerformance = WeeklyReport::getForemanPerformance();
        $weeklyConstraintStats = WeeklyReport::getConstraintStats();
        $topActivities = WeeklyReport::getTopActivities();
        $weeklyTrend = WeeklyReport::getWeeklyTrend(4);
        // Ambil status distribution untuk chart
        $statusDistribution = Activity::getStatusDistribution();

        // AMBIL DATA PROYEK UNTUK DROPDOWN
        $projects = DB::select("SELECT id, code, name FROM projects WHERE status = 'active' ORDER BY code");

        // Hitung persentase untuk chart
        $chartData = $this->prepareChartData($statusDistribution);

        return view('dashboard.admin', compact(
            'stats',
            'recentActivities',
            'projectProgress',
            'constraintSummary',
            'foremanPerformance',
            'activeConstraints',
            'chartData',
            'projects',
            'weeklySummary',
            'dailyBreakdown',
            'weeklyProjectPerformance',
            'weeklyForemanPerformance',
            'weeklyConstraintStats',
            'topActivities',
            'weeklyTrend'
        ));
    }

    /**
     * Get weekly plans data
     */
    private function getWeeklyPlans($limit = 8)
    {
        return DB::select("
            SELECT 
                l.*,
                p.name as project_name,
                p.code as project_code,
                DATEDIFF(l.week_end_date, CURDATE()) as days_remaining,
                CASE 
                    WHEN l.actual_ppc >= l.planned_ppc THEN 'success'
                    WHEN l.actual_ppc >= l.planned_ppc * 0.8 THEN 'warning'
                    ELSE 'danger'
                END as status_color,
                CASE 
                    WHEN l.actual_ppc >= l.planned_ppc THEN 'On Track'
                    WHEN l.actual_ppc >= l.planned_ppc * 0.8 THEN 'Need Attention'
                    ELSE 'Critical'
                END as status_label
            FROM lps_modules l
            JOIN projects p ON l.project_id = p.id
            ORDER BY l.week_start_date DESC
            LIMIT ?
        ", [$limit]);
    }

    /**
     * Get PPC trends for chart
     */
    private function getPPCTrends($weeks = 12)
    {
        return DB::select("
            SELECT 
                DATE_FORMAT(week_start_date, '%d/%m') as week_start,
                CONCAT('W', week_number) as week_label,
                AVG(planned_ppc) as planned_ppc,
                AVG(actual_ppc) as actual_ppc,
                AVG(actual_ppc - planned_ppc) as variance
            FROM lps_modules
            WHERE week_start_date >= DATE_SUB(CURDATE(), INTERVAL ? WEEK)
            GROUP BY week_start_date, week_number
            ORDER BY week_start_date
        ", [$weeks]);
    }

    /**
     * Get upcoming weekly targets
     */
    private function getUpcomingWeeklyTargets()
    {
        $currentWeekStart = date('Y-m-d', strtotime('monday this week'));
        $currentWeekEnd = date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                p.name as project_name,
                p.code as project_code,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as completed_targets,
                ROUND(COUNT(DISTINCT da.id) * 100.0 / NULLIF(COUNT(DISTINCT dt.id), 0), 1) as completion_rate,
                SUM(dt.planned_qty) as total_planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as total_actual_qty
            FROM projects p
            JOIN activities a ON p.id = a.project_id
            JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.target_date BETWEEN ? AND ?
            GROUP BY p.id, p.name, p.code
            ORDER BY completion_rate DESC
        ", [$currentWeekStart, $currentWeekEnd]);
    }

    /**
     * Get weekly constraint statistics
     */
    private function getWeeklyConstraintStats()
    {
        $currentWeekStart = date('Y-m-d', strtotime('monday this week'));
        $currentWeekEnd = date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                c.category,
                COUNT(*) as total,
                SUM(CASE WHEN c.severity = 'critical' THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN c.severity = 'high' THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN c.severity = 'medium' THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN c.severity = 'low' THEN 1 ELSE 0 END) as low
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            WHERE dt.target_date BETWEEN ? AND ?
            GROUP BY c.category
            ORDER BY total DESC
        ", [$currentWeekStart, $currentWeekEnd]);
    }
    /**
     * Prepare data for charts
     */
    private function prepareChartData($statusDistribution)
    {
        $data = [
            'labels' => [],
            'data' => [],
            'colors' => []
        ];

        $colorMap = [
            'in_progress' => '#667eea',
            'completed' => '#43e97b',
            'planned' => '#fa709a',
            'delayed' => '#f5576c',
            'pending' => '#a0aec0',
            'blocked' => '#f56565'
        ];

        foreach ($statusDistribution as $item) {
            $data['labels'][] = ucfirst(str_replace('_', ' ', $item->status));
            $data['data'][] = $item->percentage;
            $data['colors'][] = $colorMap[$item->status] ?? '#a0aec0';
        }

        return $data;
    }

    /**
     * Get real-time dashboard data for AJAX refresh
     */
    public function getRealtimeData()
    {
        return response()->json([
            'stats' => Project::getDashboardStats(),
            'activeConstraints' => Constraint::getActiveConstraints(5),
            'recentActivities' => Activity::getRecentActivities(5)
        ]);
    }
    private function getResolvedConstraintsStats()
    {
        return DB::select("
        SELECT 
            category,
            COUNT(*) as total_resolved,
            AVG(DATEDIFF(resolved_at, created_at)) as avg_resolution_days,
            MIN(DATEDIFF(resolved_at, created_at)) as fastest_resolution,
            MAX(DATEDIFF(resolved_at, created_at)) as slowest_resolution
        FROM constraints
        WHERE status = 'resolved'
        GROUP BY category
        ORDER BY total_resolved DESC
    ");
    }
}
