<?php
// app/Models/DailyTarget.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DailyTarget extends Model
{
    protected $table = 'daily_targets';

    protected $fillable = [
        'activity_id',
        'foreman_id',
        'target_date',
        'planned_qty',
        'assigned_team',
        'notes',
        'status'
    ];

    protected $casts = [
        'target_date' => 'date',
        'planned_qty' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Update status berdasarkan constraint dan actual
     */
    public static function updateStatus($targetId)
    {
        // Cek apakah masih ada constraint aktif
        $hasActiveConstraint = DB::table('constraints')
            ->where('daily_target_id', $targetId)
            ->whereIn('status', ['open', 'in_progress'])
            ->exists();

        // Jika masih ada constraint aktif, status tetap DELAYED/BLOCKED
        if ($hasActiveConstraint) {
            // Cek apakah ada critical
            $hasCritical = DB::table('constraints')
                ->where('daily_target_id', $targetId)
                ->where('status', 'open')
                ->where('severity', 'critical')
                ->exists();

            $newStatus = $hasCritical ? 'blocked' : 'delayed';

            DB::update("
            UPDATE daily_targets SET status = ?, updated_at = NOW() WHERE id = ?
        ", [$newStatus, $targetId]);

            return $newStatus;
        }

        // Jika tidak ada constraint aktif, hitung berdasarkan actual
        $target = DB::selectOne("
        SELECT 
            dt.*,
            da.id as has_report,
            da.actual_qty
        FROM daily_targets dt
        LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
        WHERE dt.id = ?
    ", [$targetId]);

        if ($target->has_report) {
            // Sudah ada laporan
            if ($target->actual_qty >= $target->planned_qty) {
                $newStatus = 'completed';
            } else {
                $newStatus = 'in_progress';
            }
        } else {
            $newStatus = 'pending';
        }

        DB::update("
        UPDATE daily_targets SET status = ?, updated_at = NOW() WHERE id = ?
    ", [$newStatus, $targetId]);

        return $newStatus;
    }

    /**
     * Get target statistics
     */
    public static function getStatistics($date = null)
    {
        $date = $date ?? date('Y-m-d');

        return DB::selectOne("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'delayed' THEN 1 ELSE 0 END) as delayed,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked
            FROM daily_targets
            WHERE target_date = ?
        ", [$date]);
    }


    /**
     * Get today's targets for a foreman
     */
    public static function getTodayTargetsForForeman($foremanId)
    {
        return DB::select("
            SELECT 
                dt.id,
                dt.activity_id,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.id as project_id,
                p.name as project_name,
                p.code as project_code,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.notes as target_notes,
                dt.status as target_status,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent,
                da.manpower,
                da.equipment,
                da.working_hours,
                da.remarks as report_remarks,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status IN ('open', 'in_progress')
                ) as active_constraints,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status = 'open' AND severity = 'critical'
                ) as critical_constraints,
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

    /**
     * Get upcoming targets for a foreman (next 7 days)
     */
    public static function getUpcomingTargetsForForeman($foremanId)
    {
        return DB::select("
            SELECT 
                dt.id,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.status,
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

    /**
     * Get statistics for a foreman (last 30 days)
     */
    public static function getStatisticsForForeman($foremanId)
    {
        return DB::selectOne("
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
                END), 0) as avg_achievement
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.foreman_id = ? 
                AND dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ", [$foremanId]);
    }
}
