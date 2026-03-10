<?php
// app/Models/WeeklyReport.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WeeklyReport extends Model
{
    /**
     * Get weekly summary statistics
     */
    public static function getSummary($weekStart = null, $weekEnd = null)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        return DB::selectOne("
            SELECT 
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COUNT(DISTINCT dt.foreman_id) as active_foremen,
                COUNT(DISTINCT a.project_id) as active_projects,
                COALESCE(SUM(dt.planned_qty), 0) as total_planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as total_actual_qty,
                ROUND(COALESCE(SUM(da.actual_qty), 0) * 100.0 / NULLIF(SUM(dt.planned_qty), 0), 2) as achievement_rate,
                ROUND(AVG(da.progress_percent), 2) as avg_progress,
                COUNT(DISTINCT CASE WHEN da.id IS NOT NULL THEN dt.id END) as completed_targets,
                COUNT(DISTINCT CASE WHEN c.id IS NOT NULL THEN dt.id END) as targets_with_constraints
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN activities a ON dt.activity_id = a.id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE dt.target_date BETWEEN ? AND ?
        ", [$weekStart, $weekEnd]);
    }

    /**
     * Get daily breakdown for the week
     */
    public static function getDailyBreakdown($weekStart = null, $weekEnd = null)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        $results = DB::select("
            SELECT 
                dt.target_date,
                DAYNAME(dt.target_date) as day_name,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COALESCE(SUM(dt.planned_qty), 0) as planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as actual_qty,
                ROUND(COALESCE(SUM(da.actual_qty), 0) * 100.0 / NULLIF(SUM(dt.planned_qty), 0), 2) as achievement_rate,
                COUNT(DISTINCT CASE WHEN da.id IS NOT NULL THEN dt.id END) as completed_targets,
                COUNT(DISTINCT CASE WHEN c.id IS NOT NULL THEN dt.id END) as targets_with_constraints
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE dt.target_date BETWEEN ? AND ?
            GROUP BY dt.target_date
            ORDER BY dt.target_date
        ", [$weekStart, $weekEnd]);

        // Map day names to Indonesian
        $dayMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu'
        ];

        foreach ($results as $result) {
            $result->day_name_id = $dayMap[$result->day_name] ?? $result->day_name;
        }

        return $results;
    }

    /**
     * Get weekly performance by project
     */
    public static function getProjectPerformance($weekStart = null, $weekEnd = null)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                p.id,
                p.code,
                p.name as project_name,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COALESCE(SUM(dt.planned_qty), 0) as planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as actual_qty,
                ROUND(COALESCE(SUM(da.actual_qty), 0) * 100.0 / NULLIF(SUM(dt.planned_qty), 0), 2) as achievement_rate,
                COUNT(DISTINCT CASE WHEN da.id IS NOT NULL THEN dt.id END) as completed_targets,
                COUNT(DISTINCT CASE WHEN c.id IS NOT NULL THEN dt.id END) as targets_with_constraints
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date BETWEEN ? AND ?
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE p.status = 'active'
            GROUP BY p.id, p.code, p.name
            ORDER BY achievement_rate DESC
        ", [$weekStart, $weekEnd]);
    }

    /**
     * Get weekly performance by foreman
     */
    public static function getForemanPerformance($weekStart = null, $weekEnd = null, $limit = 10)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                u.id,
                u.name as foreman_name,
                p.code as project_code,
                COUNT(DISTINCT dt.id) as assigned_targets,
                COUNT(DISTINCT da.id) as submitted_reports,
                ROUND(COUNT(DISTINCT da.id) * 100.0 / NULLIF(COUNT(DISTINCT dt.id), 0), 2) as report_rate,
                COALESCE(SUM(dt.planned_qty), 0) as planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as actual_qty,
                ROUND(COALESCE(SUM(da.actual_qty), 0) * 100.0 / NULLIF(SUM(dt.planned_qty), 0), 2) as achievement_rate,
                COUNT(DISTINCT CASE WHEN c.id IS NOT NULL THEN dt.id END) as reported_constraints
            FROM users u
            JOIN projects p ON u.project_id = p.id
            LEFT JOIN daily_targets dt ON u.id = dt.foreman_id AND dt.target_date BETWEEN ? AND ?
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE u.role = 'foreman'
            GROUP BY u.id, u.name, p.code
            ORDER BY achievement_rate DESC
            LIMIT ?
        ", [$weekStart, $weekEnd, $limit]);
    }

    /**
     * Get weekly constraint statistics
     */
    public static function getConstraintStats($weekStart = null, $weekEnd = null)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                c.category,
                COUNT(*) as total,
                SUM(CASE WHEN c.severity = 'critical' THEN 1 ELSE 0 END) as critical,
                SUM(CASE WHEN c.severity = 'high' THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN c.severity = 'medium' THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN c.severity = 'low' THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            WHERE dt.target_date BETWEEN ? AND ?
            GROUP BY c.category
            ORDER BY total DESC
        ", [$weekStart, $weekEnd]);
    }

    /**
     * Get top performing activities
     */
    public static function getTopActivities($weekStart = null, $weekEnd = null, $limit = 5)
    {
        $weekStart = $weekStart ?? date('Y-m-d', strtotime('monday this week'));
        $weekEnd = $weekEnd ?? date('Y-m-d', strtotime('sunday this week'));

        return DB::select("
            SELECT 
                a.code,
                a.name as activity_name,
                p.code as project_code,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                ROUND(COUNT(DISTINCT da.id) * 100.0 / NULLIF(COUNT(DISTINCT dt.id), 0), 2) as completion_rate,
                COALESCE(SUM(dt.planned_qty), 0) as planned_qty,
                COALESCE(SUM(da.actual_qty), 0) as actual_qty,
                ROUND(COALESCE(SUM(da.actual_qty), 0) * 100.0 / NULLIF(SUM(dt.planned_qty), 0), 2) as achievement_rate
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date BETWEEN ? AND ?
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            GROUP BY a.id, a.code, a.name, p.code
            HAVING total_targets > 0
            ORDER BY achievement_rate DESC
            LIMIT ?
        ", [$weekStart, $weekEnd, $limit]);
    }

    /**
     * Get weekly trend (last 4 weeks)
     */
    public static function getWeeklyTrend($weeks = 4)
    {
        $results = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = date('Y-m-d', strtotime("monday -{$i} week"));
            $weekEnd = date('Y-m-d', strtotime("sunday -{$i} week"));
            $weekLabel = "Minggu " . (date('W', strtotime($weekStart)));

            $summary = self::getSummary($weekStart, $weekEnd);

            $results[] = [
                'week_label' => $weekLabel,
                'week_start' => $weekStart,
                'week_end' => $weekEnd,
                'total_targets' => $summary->total_targets ?? 0,
                'total_reports' => $summary->total_reports ?? 0,
                'achievement_rate' => $summary->achievement_rate ?? 0,
                'avg_progress' => $summary->avg_progress ?? 0
            ];
        }

        return $results;
    }
}
