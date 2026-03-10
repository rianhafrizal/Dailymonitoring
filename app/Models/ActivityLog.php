<?php
// app/Models/ActivityLog.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'log_type',
        'module',
        'action',
        'table_name',
        'record_id',
        'description',
        'old_data',
        'new_data',
        'error_details',
        'error_code',
        'ip_address',
        'user_agent',
        'url',
        'method',
        'user_id',
        'user_name',
        'user_role'
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
        'error_details' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Log info activity
     */
    public static function info($module, $action, $description, $data = [])
    {
        return self::createLog('info', $module, $action, $description, $data);
    }

    /**
     * Log warning activity
     */
    public static function warning($module, $action, $description, $data = [])
    {
        return self::createLog('warning', $module, $action, $description, $data);
    }

    /**
     * Log error activity
     */
    public static function error($module, $action, $description, $errorDetails = null, $errorCode = null, $data = [])
    {
        return self::createLog('error', $module, $action, $description, array_merge($data, [
            'error_details' => $errorDetails,
            'error_code' => $errorCode
        ]));
    }

    /**
     * Create log entry
     */
    private static function createLog($logType, $module, $action, $description, $data = [])
    {
        $user = auth()->user();
        $request = request();

        $logData = [
            'log_type' => $logType,
            'module' => $module,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request ? $request->ip() : null,
            'user_agent' => $request ? $request->userAgent() : null,
            'url' => $request ? $request->fullUrl() : null,
            'method' => $request ? $request->method() : null,
            'user_id' => $user ? $user->id : null,
            'user_name' => $user ? $user->name : 'System',
            'user_role' => $user ? $user->role : 'system',
            'created_at' => now(),
            'updated_at' => now()
        ];

        // Merge dengan data tambahan
        $logData = array_merge($logData, $data);

        return DB::table('activity_logs')->insert($logData);
    }

    /**
     * Log insert operation
     */
    public static function logInsert($module, $tableName, $recordId, $newData, $description = null)
    {
        $desc = $description ?? "Insert data ke {$tableName} dengan ID {$recordId}";

        return self::info($module, 'insert', $desc, [
            'table_name' => $tableName,
            'record_id' => $recordId,
            'new_data' => json_encode($newData)
        ]);
    }

    /**
     * Log update operation
     */
    public static function logUpdate($module, $tableName, $recordId, $oldData, $newData, $description = null)
    {
        $desc = $description ?? "Update data di {$tableName} dengan ID {$recordId}";

        return self::info($module, 'update', $desc, [
            'table_name' => $tableName,
            'record_id' => $recordId,
            'old_data' => json_encode($oldData),
            'new_data' => json_encode($newData)
        ]);
    }

    /**
     * Log delete operation
     */
    public static function logDelete($module, $tableName, $recordId, $oldData, $description = null)
    {
        $desc = $description ?? "Delete data dari {$tableName} dengan ID {$recordId}";

        return self::info($module, 'delete', $desc, [
            'table_name' => $tableName,
            'record_id' => $recordId,
            'old_data' => json_encode($oldData)
        ]);
    }

    /**
     * Log error with exception
     */
    public static function logException($module, $action, \Exception $e, $additionalData = [])
    {
        return self::error(
            $module,
            $action,
            $e->getMessage(),
            [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ],
            $e->getCode(),
            $additionalData
        );
    }

    /**
     * Get logs by module
     */
    public static function getByModule($module, $limit = 100)
    {
        return DB::table('activity_logs')
            ->where('module', $module)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get error logs
     */
    public static function getErrors($limit = 100)
    {
        return DB::table('activity_logs')
            ->where('log_type', 'error')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get logs by user
     */
    public static function getByUser($userId, $limit = 100)
    {
        return DB::table('activity_logs')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Clean old logs (keep last 30 days)
     */
    public static function cleanOldLogs($days = 30)
    {
        return DB::table('activity_logs')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }
}
