{{-- resources/views/logs/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Activity Logs')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">
                <i class="fas fa-history me-2"></i>
                Activity Logs
            </h2>
        </div>
    </div>

    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <select name="module" class="form-select">
                        <option value="">All Modules</option>
                        @foreach ($modules as $module)
                            <option value="{{ $module }}" {{ request('module') == $module ? 'selected' : '' }}>
                                {{ ucfirst($module) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="log_type" class="form-select">
                        <option value="">All Types</option>
                        <option value="info" {{ request('log_type') == 'info' ? 'selected' : '' }}>Info</option>
                        <option value="warning" {{ request('log_type') == 'warning' ? 'selected' : '' }}>Warning</option>
                        <option value="error" {{ request('log_type') == 'error' ? 'selected' : '' }}>Error</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <option value="insert" {{ request('action') == 'insert' ? 'selected' : '' }}>Insert</option>
                        <option value="update" {{ request('action') == 'update' ? 'selected' : '' }}>Update</option>
                        <option value="delete" {{ request('action') == 'delete' ? 'selected' : '' }}>Delete</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}"
                        placeholder="From">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}"
                        placeholder="To">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Type</th>
                            <th>Module</th>
                            <th>Action</th>
                            <th>User</th>
                            <th>Description</th>
                            <th>IP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <span
                                        class="badge bg-{{ $log->log_type == 'error' ? 'danger' : ($log->log_type == 'warning' ? 'warning' : 'info') }}">
                                        {{ ucfirst($log->log_type) }}
                                    </span>
                                </td>
                                <td>{{ ucfirst($log->module) }}</td>
                                <td>
                                    <span
                                        class="badge bg-{{ $log->action == 'delete' ? 'danger' : ($log->action == 'update' ? 'warning' : 'success') }}">
                                        {{ ucfirst($log->action) }}
                                    </span>
                                </td>
                                <td>{{ $log->user_name }} ({{ $log->user_role }})</td>
                                <td>{{ Str::limit($log->description, 50) }}</td>
                                <td>{{ $log->ip_address }}</td>
                                <td>
                                    <a href="{{ route('logs.show', $log->id) }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        </div>
    </div>
@endsection
