<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->role == 'admin' || $user->role == 'engineer') {
            return $this->adminDashboard();
        } elseif ($user->role == 'foreman') {
            return $this->foremanDashboard();
        } else {
            return $this->schedulerDashboard();
        }
    }

    private function adminDashboard()
    {
        $stats = DB::selectOne("
            SELECT 
                COUNT(DISTINCT p.id) as total_projects,
                COUNT(DISTINCT a.id) as total_activities,
                COUNT(DISTINCT u.id) as total_foremen,
                COUNT(DISTINCT dt.id) as total_targets_today,
                COUNT(DISTINCT da.id) as total_actuals_today,
                COUNT(DISTINCT c.id) as open_constraints
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            LEFT JOIN users u ON p.id = u.project_id AND u.role = 'foreman'
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date = CURDATE()
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
        ");

        $recentActivities = DB::select("
            SELECT 
                p.name as project_name,
                a.name as activity_name,
                dt.target_date,
                dt.planned_qty,
                dt.id as target_id,
                da.id as actual_id,
                COALESCE(da.actual_qty, 0) as actual_qty,
                COALESCE(da.progress_percent, 0) as progress_percent,
                u.name as foreman_name,
                CASE 
                    WHEN da.id IS NOT NULL THEN 'reported'
                    ELSE 'pending'
                END as status
            FROM projects p
            JOIN activities a ON p.id = a.project_id
            JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            JOIN users u ON dt.foreman_id = u.id
            WHERE dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ORDER BY dt.target_date DESC, p.name
            LIMIT 20
        ");

        return view('dashboard.admin', compact('stats', 'recentActivities'));
    }

    private function foremanDashboard()
    {
        $user = Auth::user();

        // Today's target with complete data
        $todayTarget = DB::selectOne("
            SELECT 
                dt.*,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                da.id as report_id,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report,
                da.actual_qty,
                da.progress_percent,
                da.manpower,
                da.equipment,
                da.working_hours,
                da.remarks as report_remarks,
                da.latitude,
                da.longitude,
                da.location_name
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.foreman_id = ? AND dt.target_date = CURDATE()
        ", [$user->id]);

        // Upcoming targets
        $upcomingTargets = DB::select("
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
            ORDER BY dt.target_date
        ", [$user->id]);

        // Recent reports with complete data
        $recentReports = DB::select("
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
                da.manpower,
                da.equipment,
                da.working_hours,
                da.remarks,
                da.latitude,
                da.longitude,
                da.location_name,
                CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (da.actual_qty / dt.planned_qty) * 100
                    ELSE 0 
                END as achievement,
                DATE_FORMAT(da.created_at, '%d/%m/%Y %H:%i') as report_date
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ?
            ORDER BY dt.target_date DESC
            LIMIT 10
        ", [$user->id]);

        // Statistics
        $statistics = DB::selectOne("
            SELECT 
                COUNT(DISTINCT dt.id) as total_targets_30days,
                COUNT(DISTINCT da.id) as total_reports_30days,
                COUNT(DISTINCT CASE WHEN dt.status = 'completed' THEN dt.id END) as completed_targets,
                COUNT(DISTINCT CASE WHEN dt.status = 'delayed' THEN dt.id END) as delayed_targets,
                COALESCE(AVG(CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (da.actual_qty / dt.planned_qty) * 100 
                    ELSE NULL 
                END), 0) as avg_achievement,
                COUNT(DISTINCT c.id) as total_constraints,
                COUNT(DISTINCT CASE WHEN c.status = 'open' THEN c.id END) as open_constraints
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE dt.foreman_id = ? 
                AND dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ", [$user->id]);

        // Recent constraints
        $recentConstraints = DB::select("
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
        ", [$user->id]);

        return view('dashboard.foreman', compact(
            'todayTarget',
            'upcomingTargets',
            'recentReports',
            'statistics',
            'recentConstraints'
        ));
    }

    private function schedulerDashboard()
    {
        $weeklyPlans = DB::select("
            SELECT 
                p.name as project_name,
                l.week_start_date,
                l.week_end_date,
                l.week_number,
                l.planned_ppc,
                l.actual_ppc
            FROM lps_modules l
            JOIN projects p ON l.project_id = p.id
            ORDER BY l.week_start_date DESC
            LIMIT 10
        ");

        return view('dashboard.scheduler', compact('weeklyPlans'));
    }
}
