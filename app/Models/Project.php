<?php
// app/Models/Project.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    protected $table = 'projects';

    protected $fillable = [
        'name',
        'code',
        'location',
        'description',
        'start_date',
        'end_date',
        'status'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];



    /**
     * Get list of active projects for dropdown
     */
    public static function getActiveList()
    {
        return DB::select("
            SELECT id, code, name 
            FROM projects 
            WHERE status = 'active' 
            ORDER BY code
        ");
    }

    /**
     * Get project statistics for dashboard
     */
    public static function getDashboardStats()
    {
        return DB::selectOne("
            SELECT 
                COUNT(DISTINCT p.id) as total_projects,
                COUNT(DISTINCT a.id) as total_activities,
                COUNT(DISTINCT u.id) as total_foremen,
                COUNT(DISTINCT dt.id) as total_targets_today,
                COUNT(DISTINCT da.id) as total_actuals_today,
                COUNT(DISTINCT c.id) as open_constraints,
                COUNT(DISTINCT CASE WHEN c.severity = 'critical' AND c.status IN ('open', 'in_progress') THEN c.id END) as critical_constraints,
                COUNT(DISTINCT CASE WHEN dt.status = 'pending' THEN dt.id END) as pending_targets,
                COUNT(DISTINCT CASE WHEN dt.status = 'delayed' THEN dt.id END) as delayed_targets,
                COUNT(DISTINCT CASE WHEN dt.status = 'blocked' THEN dt.id END) as blocked_targets
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            LEFT JOIN users u ON p.id = u.project_id AND u.role = 'foreman'
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date = CURDATE()
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status IN ('open', 'in_progress')
        ");
    }

    /**
     * Get project progress
     */
    public static function getProjectProgress()
    {
        return DB::select("
            SELECT 
                p.id,
                p.name,
                p.code,
                COUNT(DISTINCT a.id) as total_activities,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_activities,
                SUM(CASE WHEN a.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_activities,
                SUM(CASE WHEN a.status = 'delayed' THEN 1 ELSE 0 END) as delayed_activities,
                COALESCE(AVG(a.progress_percent), 0) as avg_progress,
                SUM(a.planned_qty_total) as total_planned_qty,
                SUM(a.actual_qty_total) as total_actual_qty,
                CASE 
                    WHEN SUM(a.planned_qty_total) > 0 
                    THEN (SUM(a.actual_qty_total) / SUM(a.planned_qty_total)) * 100
                    ELSE 0 
                END as overall_progress_percent
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            GROUP BY p.id, p.name, p.code
            ORDER BY overall_progress_percent DESC
        ");
    }
}
