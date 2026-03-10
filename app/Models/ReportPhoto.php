<?php
// app/Models/ReportPhoto.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportPhoto extends Model
{
    protected $table = 'report_photos';

    protected $fillable = [
        'daily_actual_id',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'is_primary',
        'metadata'
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_primary' => 'boolean'
    ];

    public function dailyActual()
    {
        return $this->belongsTo(DailyActual::class);
    }
}
