<?php
// app/Models/DailyActual.php (jika menggunakan Eloquent)

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyActual extends Model
{
    protected $table = 'daily_actuals';

    protected $fillable = [
        'daily_target_id',
        'actual_qty',
        'manpower',
        'equipment',
        'working_hours',
        'progress_percent',
        'remarks',
        'photo',
        'photos',
        'latitude',
        'longitude',
        'location_name',
        'device_info',
        'is_offline',
        'sync_status',
        'submitted_at'
    ];

    protected $casts = [
        'photos' => 'array',
        'device_info' => 'array',
        'is_offline' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8'
    ];

    public function photos()
    {
        return $this->hasMany(ReportPhoto::class);
    }

    public function primaryPhoto()
    {
        return $this->hasOne(ReportPhoto::class)->where('is_primary', true);
    }

    public function dailyTarget()
    {
        return $this->belongsTo(DailyTarget::class);
    }
    /**
     * Get recent reports for a foreman
     */
    public static function getRecentReportsForForeman($foremanId, $limit = 10)
    {
        return DB::select("
            SELECT 
                da.id as actual_id,
                dt.id as target_id,
                dt.target_date,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                da.actual_qty,
                dt.planned_qty,
                da.progress_percent,
                da.remarks,
                da.created_at as report_date,
                CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (da.actual_qty / dt.planned_qty) * 100
                    ELSE 0 
                END as achievement,
                (
                    SELECT COUNT(*) FROM report_photos 
                    WHERE daily_actual_id = da.id
                ) as photo_count
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ?
            ORDER BY dt.target_date DESC
            LIMIT ?
        ", [$foremanId, $limit]);
    }
}
