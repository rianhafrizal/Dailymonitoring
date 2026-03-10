<?php
// app/Http/Controllers/Dashboard/SchedulerDashboardController.php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SchedulerDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:scheduler,admin,engineer');
    }

    public function index()
    {
        $user = Auth::user();

        // Get all active projects
        $projects = $this->getActiveProjects();

        // Get weekly plans summary
        $weeklyPlans = $this->getWeeklyPlans();

        // Get PPC trends
        $ppcTrends = $this->getPPCTrends();

        // Get upcoming targets
        $upcomingTargets = $this->getUpcomingTargets();

        // Get constraint analysis
        $constraintAnalysis = $this->getConstraintAnalysis();

        // Get productivity metrics
        $productivityMetrics = $this->getProductivityMetrics();

        return view('dashboard.scheduler', compact(
            'projects',
            'weeklyPlans',
            'ppcTrends',
            'upcomingTargets',
            'constraintAnalysis',
            'productivityMetrics'
        ));
    }

    /**
     * Get all active projects
     */
    private function getActiveProjects()
    {
        return DB::select("
            SELECT 
                p.id,
                p.name,
                p.code,
                p.location,
                p.start_date,
                p.end_date,
                p.status,
                COUNT(DISTINCT a.id) as total_activities,
                COALESCE(AVG(a.progress_percent), 0) as avg_progress,
                (SELECT COUNT(*) FROM daily_targets dt 
                 JOIN activities a2 ON dt.activity_id = a2.id 
                 WHERE a2.project_id = p.id AND dt.target_date >= CURDATE()) as upcoming_targets
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            WHERE p.status = 'active'
            GROUP BY p.id, p.name, p.code, p.location, p.start_date, p.end_date, p.status
            ORDER BY p.start_date
        ");
    }

    /**
     * Get weekly work plans (LPS)
     */
    private function getWeeklyPlans()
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
                END as status_color
            FROM lps_modules l
            JOIN projects p ON l.project_id = p.id
            WHERE l.week_end_date >= DATE_SUB(CURDATE(), INTERVAL 4 WEEK)
            ORDER BY l.week_start_date DESC
            LIMIT 15
        ");
    }

    /**
     * Get PPC (Percent Plan Complete) trends
     */
    private function getPPCTrends()
    {
        $trends = DB::select("
            SELECT 
                DATE_FORMAT(week_start_date, '%Y-%m-%d') as week_start,
                DATE_FORMAT(week_end_date, '%Y-%m-%d') as week_end,
                CONCAT('Minggu ', week_number) as week_label,
                AVG(planned_ppc) as avg_planned,
                AVG(actual_ppc) as avg_actual,
                AVG(actual_ppc - planned_ppc) as variance
            FROM lps_modules
            WHERE week_start_date >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)
            GROUP BY week_start_date, week_end_date, week_number
            ORDER BY week_start_date
        ");

        return $trends;
    }

    /**
     * Get upcoming targets for scheduling
     */
    private function getUpcomingTargets()
    {
        return DB::select("
            SELECT 
                dt.id,
                dt.target_date,
                dt.planned_qty,
                dt.status as target_status,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name,
                DATEDIFF(dt.target_date, CURDATE()) as days_left,
                CASE 
                    WHEN dt.target_date = CURDATE() THEN 'today'
                    WHEN dt.target_date < CURDATE() THEN 'overdue'
                    ELSE 'upcoming'
                END as date_status,
                da.id as has_report
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.target_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 2 DAY) 
                AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
            ORDER BY 
                CASE 
                    WHEN dt.target_date < CURDATE() THEN 0
                    ELSE 1
                END,
                dt.target_date
            LIMIT 30
        ");
    }

    /**
     * Get constraint analysis for scheduling
     */
    private function getConstraintAnalysis()
    {
        $constraints = DB::select("
            SELECT 
                c.category,
                c.severity,
                COUNT(*) as total,
                COUNT(DISTINCT a.project_id) as affected_projects,
                COUNT(DISTINCT a.id) as affected_activities,
                AVG(CASE 
                    WHEN c.status = 'resolved' 
                    THEN DATEDIFF(c.resolved_at, c.created_at) 
                    ELSE NULL 
                END) as avg_resolution_days,
                SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) as open_count
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE c.created_at >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
            GROUP BY c.category, c.severity
            ORDER BY 
                CASE c.severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
        ");

        return $constraints;
    }

    /**
     * Get productivity metrics
     */
    private function getProductivityMetrics()
    {
        return DB::selectOne("
            SELECT 
                COUNT(DISTINCT dt.id) as total_targets_month,
                COUNT(DISTINCT da.id) as total_reports_month,
                COUNT(DISTINCT CASE WHEN dt.target_date < CURDATE() AND da.id IS NULL THEN dt.id END) as missed_targets,
                COALESCE(AVG(CASE 
                    WHEN da.actual_qty > 0 AND dt.planned_qty > 0
                    THEN (da.actual_qty / dt.planned_qty) * 100 
                    ELSE NULL 
                END), 0) as avg_achievement,
                COALESCE(AVG(da.manpower), 0) as avg_manpower,
                COALESCE(AVG(da.working_hours), 0) as avg_working_hours,
                COALESCE(SUM(da.actual_qty) / NULLIF(SUM(da.manpower * da.working_hours), 0), 0) as productivity_rate
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.target_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()
        ");
    }

    /**
     * Get detailed weekly workplan for a specific project
     */
    public function weeklyWorkplan(Request $request, $projectId = null)
    {
        $projectId = $projectId ?? $request->get('project_id');
        $weekStart = $request->get('week_start', date('Y-m-d', strtotime('monday this week')));
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

        $projects = DB::select("SELECT id, name, code FROM projects WHERE status = 'active'");

        if ($projectId) {
            // Get activities with planned vs actual
            $activities = DB::select("
                SELECT 
                    a.*,
                    p.name as project_name,
                    COALESCE((
                        SELECT SUM(dt.planned_qty) 
                        FROM daily_targets dt 
                        WHERE dt.activity_id = a.id 
                        AND dt.target_date BETWEEN ? AND ?
                    ), 0) as weekly_planned,
                    COALESCE((
                        SELECT SUM(da.actual_qty) 
                        FROM daily_targets dt 
                        JOIN daily_actuals da ON dt.id = da.daily_target_id
                        WHERE dt.activity_id = a.id 
                        AND dt.target_date BETWEEN ? AND ?
                    ), 0) as weekly_actual,
                    (
                        SELECT COUNT(DISTINCT dt.target_date)
                        FROM daily_targets dt 
                        WHERE dt.activity_id = a.id 
                        AND dt.target_date BETWEEN ? AND ?
                    ) as working_days
                FROM activities a
                JOIN projects p ON a.project_id = p.id
                WHERE a.project_id = ? AND a.status != 'completed'
                ORDER BY a.code
            ", [$weekStart, $weekEnd, $weekStart, $weekEnd, $weekStart, $weekEnd, $projectId]);

            // Get daily breakdown for the week
            $dailyBreakdown = DB::select("
                SELECT 
                    dt.target_date,
                    dt.activity_id,
                    a.code as activity_code,
                    a.name as activity_name,
                    dt.planned_qty,
                    COALESCE(da.actual_qty, 0) as actual_qty,
                    COALESCE(da.progress_percent, 0) as progress,
                    CASE WHEN da.id IS NOT NULL THEN true ELSE false END as is_reported
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
                WHERE a.project_id = ? AND dt.target_date BETWEEN ? AND ?
                ORDER BY dt.target_date, a.code
            ", [$projectId, $weekStart, $weekEnd]);

            // Get existing LPS module
            $lpsModule = DB::selectOne("
                SELECT * FROM lps_modules 
                WHERE project_id = ? AND week_start_date = ?
            ", [$projectId, $weekStart]);

            // Calculate PPC
            $ppc = $this->calculatePPC($projectId, $weekStart, $weekEnd);
        } else {
            $activities = [];
            $dailyBreakdown = [];
            $lpsModule = null;
            $ppc = null;
        }

        return view('lps.weekly-workplan', compact(
            'projects',
            'activities',
            'dailyBreakdown',
            'lpsModule',
            'ppc',
            'projectId',
            'weekStart',
            'weekEnd'
        ));
    }

    /**
     * Calculate PPC (Percent Plan Complete)
     */
    private function calculatePPC($projectId, $weekStart, $weekEnd)
    {
        return DB::selectOne("
            WITH weekly_targets AS (
                SELECT 
                    dt.id,
                    dt.activity_id,
                    dt.planned_qty,
                    CASE 
                        WHEN da.id IS NOT NULL AND da.actual_qty >= dt.planned_qty THEN 1
                        ELSE 0
                    END as is_completed
                FROM daily_targets dt
                LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
                WHERE dt.target_date BETWEEN ? AND ?
                AND dt.activity_id IN (SELECT id FROM activities WHERE project_id = ?)
            )
            SELECT 
                COUNT(*) as total_targets,
                SUM(is_completed) as completed_targets,
                ROUND((SUM(is_completed) / COUNT(*)) * 100, 2) as ppc
            FROM weekly_targets
        ", [$weekStart, $weekEnd, $projectId]);
    }

    /**
     * Save weekly workplan
     */
    public function saveWeeklyWorkplan(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'week_start' => 'required|date',
            'week_end' => 'required|date|after:week_start',
            'planned_ppc' => 'required|numeric|min:0|max:100',
            'weekly_workplan' => 'nullable|json',
            'constraints_analysis' => 'nullable|json'
        ]);

        $weekNumber = date('W', strtotime($request->week_start));

        // Calculate actual PPC
        $ppc = $this->calculatePPC($request->project_id, $request->week_start, $request->week_end);
        $actualPPC = $ppc ? $ppc->ppc : 0;

        DB::insert("
            INSERT INTO lps_modules 
            (project_id, week_start_date, week_end_date, week_number, planned_ppc, actual_ppc, weekly_workplan, constraints_analysis, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                week_end_date = VALUES(week_end_date),
                planned_ppc = VALUES(planned_ppc),
                actual_ppc = VALUES(actual_ppc),
                weekly_workplan = VALUES(weekly_workplan),
                constraints_analysis = VALUES(constraints_analysis),
                updated_at = NOW()
        ", [
            $request->project_id,
            $request->week_start,
            $request->week_end,
            $weekNumber,
            $request->planned_ppc,
            $actualPPC,
            $request->weekly_workplan,
            $request->constraints_analysis
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Weekly workplan saved successfully',
            'actual_ppc' => $actualPPC
        ]);
    }

    /**
     * Get constraint forecast
     */
    public function constraintForecast(Request $request)
    {
        $projectId = $request->get('project_id');
        $weeks = $request->get('weeks', 4);

        $forecast = DB::select("
            SELECT 
                DATE_FORMAT(dt.target_date, '%Y-%u') as week_number,
                COUNT(DISTINCT c.id) as predicted_constraints,
                COUNT(DISTINCT CASE WHEN c.severity IN ('critical', 'high') THEN c.id END) as high_impact,
                COUNT(DISTINCT CASE WHEN c.category = 'material' THEN c.id END) as material_issues,
                COUNT(DISTINCT CASE WHEN c.category = 'manpower' THEN c.id END) as manpower_issues,
                COUNT(DISTINCT CASE WHEN c.category = 'equipment' THEN c.id END) as equipment_issues
            FROM daily_targets dt
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE dt.project_id = ? 
                AND dt.target_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? WEEK)
            GROUP BY DATE_FORMAT(dt.target_date, '%Y-%u')
            ORDER BY week_number
        ", [$projectId, $weeks]);

        return response()->json($forecast);
    }

    /**
     * Export weekly schedule
     */
    public function exportWeeklySchedule(Request $request)
    {
        $projectId = $request->get('project_id');
        $weekStart = $request->get('week_start');

        $schedule = DB::select("
            SELECT 
                dt.target_date,
                a.code as activity_code,
                a.name as activity_name,
                dt.planned_qty,
                a.unit,
                u.name as foreman_name,
                dt.assigned_team,
                COALESCE(da.actual_qty, 0) as actual_qty,
                COALESCE(da.progress_percent, 0) as progress,
                c.category as constraint_category,
                c.severity as constraint_severity
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN users u ON dt.foreman_id = u.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE a.project_id = ? AND dt.target_date BETWEEN ? AND DATE_ADD(?, INTERVAL 6 DAY)
            ORDER BY dt.target_date, a.code
        ", [$projectId, $weekStart, $weekStart]);

        // Return as Excel/PDF
        // ...
    }
}
