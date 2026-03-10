<?php
// app/Traits/LogsActivity.php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

trait LogsActivity
{
    /**
     * Log insert activity
     */
    protected function logInsert($module, $tableName, $recordId, $newData, $description = null)
    {
        ActivityLog::logInsert($module, $tableName, $recordId, $newData, $description);
    }

    /**
     * Log update activity
     */
    protected function logUpdate($module, $tableName, $recordId, $oldData, $newData, $description = null)
    {
        ActivityLog::logUpdate($module, $tableName, $recordId, $oldData, $newData, $description);
    }

    /**
     * Log delete activity
     */
    protected function logDelete($module, $tableName, $recordId, $oldData, $description = null)
    {
        ActivityLog::logDelete($module, $tableName, $recordId, $oldData, $description);
    }

    /**
     * Log error (simple version)
     */
    protected function logError($module, $action, $error, $additionalData = [])
    {
        if ($error instanceof \Exception) {
            ActivityLog::logException($module, $action, $error, $additionalData);
        } else {
            ActivityLog::error($module, $action, $error, null, null, $additionalData);
        }
    }

    /**
     * Log exception (detailed version)
     */
    protected function logException($module, $action, \Exception $e, $additionalData = [])
    {
        ActivityLog::logException($module, $action, $e, $additionalData);
    }

    /**
     * Log info
     */
    protected function logInfo($module, $action, $description, $data = [])
    {
        ActivityLog::info($module, $action, $description, $data);
    }

    /**
     * Log warning
     */
    protected function logWarning($module, $action, $description, $data = [])
    {
        ActivityLog::warning($module, $action, $description, $data);
    }

    /**
     * Get old data for update
     */
    protected function getOldData($table, $id)
    {
        return DB::table($table)->find($id);
    }

    /**
     * Get changes between old and new data
     */
    protected function getChanges($oldData, $newData)
    {
        if (!$oldData) return [];

        $oldArray = (array) $oldData;
        $newArray = (array) $newData;

        $changes = [];
        foreach ($newArray as $key => $value) {
            // Skip jika key tidak ada di oldData atau nilainya sama
            if (!isset($oldArray[$key]) || $oldArray[$key] == $value) {
                continue;
            }

            // Skip untuk field tertentu
            if (in_array($key, ['created_at', 'updated_at', 'id'])) {
                continue;
            }

            $changes[$key] = [
                'old' => $oldArray[$key],
                'new' => $value
            ];
        }

        return $changes;
    }
}
