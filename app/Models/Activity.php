<?php
// app/Models/Activity.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Activity extends Model
{
    protected $table = 'activities';

    protected $fillable = [
        'project_id',
        'code',
        'name',
        'description',
        'unit',
        'planned_qty_total',
        'actual_qty_total',
        'progress_percent',
        'planned_start_date',
        'planned_end_date',
        'status'
    ];

    protected $casts = [
        'planned_start_date' => 'date',
        'planned_end_date' => 'date',
        'planned_qty_total' => 'float',
        'actual_qty_total' => 'float',
        'progress_percent' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Update progress activity berdasarkan ID activity
     * 
     * @param int $activityId
     * @return object|null Data activity setelah update
     */
    public static function updateProgress($activityId)
    {
        // Hitung TOTAL actual dari SEMUA target dalam activity ini
        $totals = DB::selectOne("
            SELECT 
                a.id,
                a.code,
                a.name,
                a.planned_qty_total,
                COALESCE(SUM(da.actual_qty), 0) as total_actual,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                SUM(CASE WHEN dt.status = 'completed' THEN 1 ELSE 0 END) as completed_targets
            FROM activities a
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE a.id = ?
            GROUP BY a.id, a.code, a.name, a.planned_qty_total
        ", [$activityId]);

        if (!$totals) {
            Log::warning("Activity with ID {$activityId} not found");
            return null;
        }

        // Hitung progress
        $progressPercent = 0;
        if ($totals->planned_qty_total > 0) {
            $progressPercent = ($totals->total_actual / $totals->planned_qty_total) * 100;
            if ($progressPercent > 100) $progressPercent = 100;
        }

        // Tentukan status activity
        $status = self::determineStatus($progressPercent, $totals->total_targets, $totals->total_reports);

        // Update activity
        DB::update("
            UPDATE activities 
            SET actual_qty_total = ?,
                progress_percent = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ", [
            $totals->total_actual,
            $progressPercent,
            $status,
            $activityId
        ]);

        // Log untuk debugging
        Log::info("Activity {$activityId} updated: total_actual={$totals->total_actual}, progress={$progressPercent}%, status={$status}");

        // Ambil data terbaru
        return self::getProgress($activityId);
    }


    /**
     * Get recent activities for dashboard
     */
    public static function getRecentActivities($limit = 20)
    {
        return DB::select("
            SELECT 
                p.name as project_name,
                a.name as activity_name,
                dt.target_date,
                dt.planned_qty,
                dt.id as target_id,
                da.id as actual_id,
                COALESCE(da.actual_qty, 0) as actual_qty,
                u.name as foreman_name,
                dt.status,
                CASE 
                    WHEN da.id IS NOT NULL THEN 'reported'
                    ELSE 'pending'
                END as report_status,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                ) as active_constraints
            FROM projects p
            JOIN activities a ON p.id = a.project_id
            JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            JOIN users u ON dt.foreman_id = u.id
            WHERE dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ORDER BY dt.target_date DESC, p.name
            LIMIT ?
        ", [$limit]);
    }


    /**
     * Get activity status distribution
     */
    public static function getStatusDistribution()
    {
        return DB::select("
            SELECT 
                status,
                COUNT(*) as total,
                ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM activities), 1) as percentage
            FROM activities
            GROUP BY status
        ");
    }

    /**
     * Update progress activity berdasarkan target ID
     * 
     * @param int $targetId
     * @return object|null Data activity setelah update
     */
    public static function updateProgressByTarget($targetId)
    {
        // Get activity_id dari target
        $target = DB::selectOne("
            SELECT activity_id FROM daily_targets WHERE id = ?
        ", [$targetId]);

        if (!$target) {
            Log::warning("Target with ID {$targetId} not found");
            return null;
        }

        return self::updateProgress($target->activity_id);
    }

    /**
     * Update progress activity berdasarkan actual ID
     * 
     * @param int $actualId
     * @return object|null Data activity setelah update
     */
    public static function updateProgressByActual($actualId)
    {
        // Get target_id dari actual, lalu activity_id dari target
        $actual = DB::selectOne("
            SELECT dt.activity_id 
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            WHERE da.id = ?
        ", [$actualId]);

        if (!$actual) {
            Log::warning("Actual with ID {$actualId} not found");
            return null;
        }

        return self::updateProgress($actual->activity_id);
    }

    /**
     * Get progress activity
     * 
     * @param int $activityId
     * @return object|null
     */
    public static function getProgress($activityId)
    {
        return DB::selectOne("
            SELECT 
                id,
                code,
                name,
                planned_qty_total,
                actual_qty_total,
                progress_percent,
                status,
                updated_at
            FROM activities
            WHERE id = ?
        ", [$activityId]);
    }

    /**
     * Bulk update progress untuk semua activity dalam proyek
     * 
     * @param int $projectId
     * @return array
     */
    public static function bulkUpdateProgress($projectId)
    {
        $activities = DB::select("
            SELECT id FROM activities WHERE project_id = ?
        ", [$projectId]);

        $results = [];
        foreach ($activities as $activity) {
            $results[] = self::updateProgress($activity->id);
        }

        return $results;
    }

    /**
     * Tentukan status berdasarkan progress
     * 
     * @param float $progressPercent
     * @param int $totalTargets
     * @param int $totalReports
     * @return string
     */
    private static function determineStatus($progressPercent, $totalTargets, $totalReports)
    {
        if ($progressPercent >= 100) {
            return 'completed';
        } elseif ($progressPercent > 0) {
            return 'in_progress';
        } elseif ($totalTargets > 0 && $totalReports > 0) {
            return 'in_progress';
        } else {
            return 'planned';
        }
    }

    /**
     * Get statistik lengkap activity
     * 
     * @param int $activityId
     * @return object|null
     */
    public static function getDetailedStats($activityId)
    {
        return DB::selectOne("
            SELECT 
                a.*,
                p.name as project_name,
                p.code as project_code,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COALESCE(SUM(dt.planned_qty), 0) as sum_planned,
                COALESCE(SUM(da.actual_qty), 0) as sum_actual,
                AVG(da.progress_percent) as avg_progress,
                COUNT(DISTINCT c.id) as total_constraints,
                SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) as open_constraints
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE a.id = ?
            GROUP BY a.id
        ", [$activityId]);
    }
}
