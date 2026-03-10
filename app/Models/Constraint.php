<?php
// app/Models/Constraint.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Constraint extends Model
{
    protected $table = 'constraints';

    protected $fillable = [
        'daily_target_id',
        'category',
        'description',
        'severity',
        'status',
        'resolution',
        'resolved_by',
        'resolved_at'
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // ================ CONSTANTS ================
    const CATEGORIES = [
        'tools' => 'Tools - Peralatan',
        'information' => 'Information - Informasi',
        'material' => 'Material - Bahan',
        'manpower' => 'Manpower - Tenaga Kerja',
        'equipment' => 'Equipment - Alat Berat',
        'safety' => 'Safety - Keselamatan',
        'space' => 'Space - Ruang Kerja',
        'other' => 'Lainnya'
    ];

    const SEVERITIES = [
        'low' => 'Low - Ringan',
        'medium' => 'Medium - Sedang',
        'high' => 'High - Tinggi',
        'critical' => 'Critical - Kritis'
    ];

    const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved'
    ];

    // ================ RELATIONSHIPS ================

    public function dailyTarget()
    {
        return $this->belongsTo(DailyTarget::class, 'daily_target_id');
    }

    public function resolvedBy()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // ================ SCOPES ================

    public function scopeStatus($query, $status)
    {
        if ($status) {
            return $query->where('constraints.status', $status);
        }
        return $query;
    }

    public function scopeSeverity($query, $severity)
    {
        if ($severity) {
            return $query->where('constraints.severity', $severity);
        }
        return $query;
    }

    public function scopeCategory($query, $category)
    {
        if ($category) {
            return $query->where('constraints.category', $category);
        }
        return $query;
    }

    public function scopeProject($query, $projectId)
    {
        if ($projectId) {
            return $query->where('projects.id', $projectId);
        }
        return $query;
    }

    public function scopeForeman($query, $foremanId)
    {
        if ($foremanId) {
            return $query->where('daily_targets.foreman_id', $foremanId);
        }
        return $query;
    }

    // ================ QUERY METHODS ================

    /**
     * Get all constraints with related data
     */
    public static function getAllWithRelations($filters = [])
    {
        $query = DB::table('constraints')
            ->select(
                'constraints.*',
                'daily_targets.target_date',
                'daily_targets.planned_qty',
                'activities.id as activity_id',
                'activities.name as activity_name',
                'activities.code as activity_code',
                'activities.unit',
                'projects.id as project_id',
                'projects.name as project_name',
                'projects.code as project_code',
                'users.id as foreman_id',
                'users.name as foreman_name',
                'resolver.id as resolved_by_id',
                'resolver.name as resolved_by_name'
            )
            ->join('daily_targets', 'constraints.daily_target_id', '=', 'daily_targets.id')
            ->join('activities', 'daily_targets.activity_id', '=', 'activities.id')
            ->join('projects', 'activities.project_id', '=', 'projects.id')
            ->join('users', 'daily_targets.foreman_id', '=', 'users.id')
            ->leftJoin('users as resolver', 'constraints.resolved_by', '=', 'resolver.id')
            // HAPUS WHERE deleted_at - karena kolom tidak ada
            // ->where('constraints.deleted_at', null)
        ;

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('constraints.status', $filters['status']);
        }

        if (!empty($filters['severity'])) {
            $query->where('constraints.severity', $filters['severity']);
        }

        if (!empty($filters['category'])) {
            $query->where('constraints.category', $filters['category']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('projects.id', $filters['project_id']);
        }

        if (!empty($filters['foreman_id'])) {
            $query->where('daily_targets.foreman_id', $filters['foreman_id']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereBetween('constraints.created_at', [$filters['date_from'], $filters['date_to']]);
        }

        // Order by priority (critical first)
        $query->orderByRaw("
            CASE constraints.severity 
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END
        ")->orderBy('constraints.created_at', 'desc');

        return $query->get();
    }

    /**
     * Get single constraint with relations
     */
    public static function getWithRelations($id)
    {
        return DB::table('constraints')
            ->select(
                'constraints.*',
                'daily_targets.target_date',
                'daily_targets.planned_qty',
                'activities.id as activity_id',
                'activities.name as activity_name',
                'activities.code as activity_code',
                'activities.unit',
                'projects.id as project_id',
                'projects.name as project_name',
                'projects.code as project_code',
                'users.id as foreman_id',
                'users.name as foreman_name',
                'resolver.id as resolved_by_id',
                'resolver.name as resolved_by_name'
            )
            ->join('daily_targets', 'constraints.daily_target_id', '=', 'daily_targets.id')
            ->join('activities', 'daily_targets.activity_id', '=', 'activities.id')
            ->join('projects', 'activities.project_id', '=', 'projects.id')
            ->join('users', 'daily_targets.foreman_id', '=', 'users.id')
            ->leftJoin('users as resolver', 'constraints.resolved_by', '=', 'resolver.id')
            ->where('constraints.id', $id)
            // HAPUS WHERE deleted_at
            // ->where('constraints.deleted_at', null)
            ->first();
    }

    /**
     * Get constraint summary for dashboard
     */
    public static function getSummary()
    {
        return DB::select("
            SELECT 
                category,
                severity,
                COUNT(*) as total,
                COUNT(DISTINCT p.id) as affected_projects
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE c.status IN ('open', 'in_progress')
            GROUP BY category, severity
            ORDER BY 
                CASE severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
        ");
    }

    /**
     * Get active constraints for dashboard
     */
    public static function getActiveConstraints($limit = 5)
    {
        return DB::select("
            SELECT 
                c.*,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name,
                a.name as activity_name,
                DATEDIFF(CURDATE(), c.created_at) as days_open
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE c.status IN ('open', 'in_progress')
            ORDER BY 
                CASE c.severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                c.created_at DESC
            LIMIT ?
        ", [$limit]);
    }

    /**
     * Get TIMNESS category statistics
     */
    public static function getTimnessStats($filters = [])
    {
        $query = DB::table('constraints')
            ->select(
                'constraints.category',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN constraints.status IN ("open", "in_progress") THEN 1 ELSE 0 END) as active'),
                DB::raw('SUM(CASE WHEN constraints.status = "resolved" THEN 1 ELSE 0 END) as resolved'),
                DB::raw('SUM(CASE WHEN constraints.severity = "critical" THEN 1 ELSE 0 END) as critical'),
                DB::raw('SUM(CASE WHEN constraints.severity = "high" THEN 1 ELSE 0 END) as high')
            )
            ->join('daily_targets', 'constraints.daily_target_id', '=', 'daily_targets.id')
            ->join('activities', 'daily_targets.activity_id', '=', 'activities.id')
            ->join('projects', 'activities.project_id', '=', 'projects.id');

        if (!empty($filters['project_id'])) {
            $query->where('projects.id', $filters['project_id']);
        }

        if (!empty($filters['foreman_id'])) {
            $query->where('daily_targets.foreman_id', $filters['foreman_id']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereBetween('constraints.created_at', [$filters['date_from'], $filters['date_to']]);
        }

        $results = $query->groupBy('constraints.category')->get();

        // Format dengan informasi TIMNESS
        $stats = [];
        foreach ($results as $row) {
            $stats[$row->category] = [
                'total' => $row->total,
                'active' => $row->active,
                'resolved' => $row->resolved,
                'critical' => $row->critical,
                'high' => $row->high
            ];
        }

        return $stats;
    }

    /**
     * Get severity distribution
     */
    public static function getSeverityDistribution($filters = [])
    {
        $query = DB::table('constraints')
            ->select(
                'constraints.severity',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN constraints.status = "open" THEN 1 ELSE 0 END) as open')
            )
            ->join('daily_targets', 'constraints.daily_target_id', '=', 'daily_targets.id')
            ->join('activities', 'daily_targets.activity_id', '=', 'activities.id')
            ->join('projects', 'activities.project_id', '=', 'projects.id');

        if (!empty($filters['project_id'])) {
            $query->where('projects.id', $filters['project_id']);
        }

        $results = $query->groupBy('constraints.severity')->get();

        $distribution = [];
        foreach ($results as $row) {
            $distribution[$row->severity] = [
                'total' => $row->total,
                'open' => $row->open
            ];
        }

        return $distribution;
    }

    /**
     * Create a new constraint
     */
    public static function createConstraint($data)
    {
        return DB::table('constraints')->insertGetId([
            'daily_target_id' => $data['daily_target_id'],
            'category' => $data['category'],
            'description' => $data['description'],
            'severity' => $data['severity'],
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Mark constraint as resolved
     */
    public static function markAsResolved($id, $resolution, $resolvedBy)
    {
        return DB::table('constraints')
            ->where('id', $id)
            ->update([
                'status' => 'resolved',
                'resolution' => $resolution,
                'resolved_by' => $resolvedBy,
                'resolved_at' => now(),
                'updated_at' => now()
            ]);
    }

    /**
     * Update constraint
     */
    public static function updateConstraint($id, $data)
    {
        $updateData = [
            'category' => $data['category'],
            'description' => $data['description'],
            'severity' => $data['severity'],
            'status' => $data['status'],
            'updated_at' => now()
        ];

        return DB::table('constraints')
            ->where('id', $id)
            ->update($updateData);
    }

    /**
     * Delete constraint
     */
    public static function deleteConstraint($id)
    {
        return DB::table('constraints')
            ->where('id', $id)
            ->delete();
    }

    /**
     * Get average resolution time in days
     */
    public static function getAvgResolutionTime($filters = [])
    {
        $query = DB::table('constraints')
            ->select(DB::raw('AVG(DATEDIFF(resolved_at, created_at)) as avg_days'))
            ->where('status', 'resolved')
            ->whereNotNull('resolved_at');

        if (!empty($filters['project_id'])) {
            $query->whereIn('daily_target_id', function ($q) use ($filters) {
                $q->select('id')->from('daily_targets')
                    ->whereIn('activity_id', function ($q2) use ($filters) {
                        $q2->select('id')->from('activities')
                            ->where('project_id', $filters['project_id']);
                    });
            });
        }

        $result = $query->first();
        return $result->avg_days ?? 0;
    }

    /**
     * Get active constraints for a foreman
     */
    public static function getActiveForForeman($foremanId, $limit = 5)
    {
        return DB::select("
            SELECT 
                c.id,
                c.category,
                c.description,
                c.severity,
                c.status,
                c.created_at,
                a.code as activity_code,
                a.name as activity_name,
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
            LIMIT ?
        ", [$foremanId, $limit]);
    }

    /**
     * Get resolved constraints for a foreman
     */
    public static function getResolvedForForeman($foremanId, $limit = 5)
    {
        return DB::select("
            SELECT 
                c.id,
                c.category,
                c.description,
                c.severity,
                c.resolution,
                c.resolved_at,
                a.code as activity_code,
                a.name as activity_name,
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
     * Get constraint statistics for a foreman
     */
    public static function getStatisticsForForeman($foremanId)
    {
        return DB::selectOne("
            SELECT 
                COUNT(*) as total_constraints,
                COUNT(CASE WHEN status IN ('open', 'in_progress') THEN 1 END) as open_constraints,
                COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_constraints,
                COUNT(CASE WHEN severity = 'critical' AND status IN ('open', 'in_progress') THEN 1 END) as critical_constraints
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            WHERE dt.foreman_id = ?
        ", [$foremanId]);
    }
}
