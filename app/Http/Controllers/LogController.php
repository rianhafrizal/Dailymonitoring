<?php
// app/Http/Controllers/LogController.php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    public function index(Request $request)
    {
        $query = ActivityLog::query();

        // Filter by module
        if ($request->module) {
            $query->where('module', $request->module);
        }

        // Filter by log type
        if ($request->log_type) {
            $query->where('log_type', $request->log_type);
        }

        // Filter by action
        if ($request->action) {
            $query->where('action', $request->action);
        }

        // Filter by date
        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(50);

        // Get distinct modules for filter
        $modules = ActivityLog::distinct()->pluck('module');

        return view('logs.index', compact('logs', 'modules'));
    }

    public function show($id)
    {
        $log = ActivityLog::findOrFail($id);
        return view('logs.show', compact('log'));
    }

    public function errors()
    {
        $errors = ActivityLog::where('log_type', 'error')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('logs.errors', compact('errors'));
    }

    public function userLogs($userId)
    {
        $logs = ActivityLog::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('logs.user', compact('logs', 'userId'));
    }
}
