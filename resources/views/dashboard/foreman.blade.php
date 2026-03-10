{{-- resources/views/dashboard/foreman.blade.php --}}
@extends('layouts.app')

@section('title', 'Foreman Dashboard')

@section('content')
    @push('styles')
        <style>
            /* Existing styles... */

            /* Tab styling */
            .card-header-tabs .nav-link {
                color: rgba(255, 255, 255, 0.8) !important;
                border: none;
                padding: 0.5rem 1rem;
                margin-right: 0.25rem;
                border-radius: 0.375rem 0.375rem 0 0;
            }

            .card-header-tabs .nav-link:hover {
                color: white !important;
                background-color: rgba(255, 255, 255, 0.1);
            }

            .card-header-tabs .nav-link.active {
                color: #333 !important;
                background-color: white !important;
                border: none;
                font-weight: 500;
            }

            .card-header-tabs .nav-link.active i {
                color: #333 !important;
            }

            .card-header-tabs .badge {
                font-size: 0.7rem;
                padding: 0.25rem 0.5rem;
            }

            /* Hapus class text-white dari nav-link karena sudah diatur di CSS */
        </style>
    @endpush
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon success me-3">
                    <i class="fas fa-hard-hat"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Foreman Dashboard</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-calendar-alt me-2"></i>
                        {{ date('l, d F Y') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- resources/views/dashboard/foreman.blade.php --}}
    {{-- Bagian Statistics Cards --}}

    {{-- Bagian Statistics Cards - Opsi 5 dengan Link --}}

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-bullseye"></i>
                </div>
                <div class="stat-value">{{ $statistics->total_targets_30days ?? 0 }}</div>
                <div class="stat-label">Targets (30 days)</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value">{{ $statistics->completed_targets ?? 0 }}</div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value">{{ number_format($statistics->avg_achievement ?? 0, 1) }}%</div>
                <div class="stat-label">Avg Achievement</div>
            </div>
        </div>
        <div class="col-md-3">
            <a href="{{ route('constraints.index', ['status' => 'open']) }}" class="text-decoration-none">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-icon danger mb-2" style="width: 40px; height: 40px; font-size: 20px;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-value">{{ $statistics->open_constraints ?? 0 }}</div>
                            <div class="stat-label">Open</div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('constraints.index', ['status' => 'resolved']) }}"
                                class="text-decoration-none">
                                <span class="badge bg-success">{{ $statistics->resolved_constraints ?? 0 }}</span>
                                <small class="text-muted d-block">Resolved</small>
                            </a>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top">
                        <div class="d-flex justify-content-between small">
                            <span class="text-danger">Critical: {{ $statistics->critical_constraints ?? 0 }}</span>
                            <span class="text-warning">High: {{ $statistics->high_constraints ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <!-- Today's Targets Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-lg">
                <div
                    class="card-header bg-gradient-primary text-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-bullseye me-2"></i>
                        Today's Targets ({{ count($todayTargets) }})
                    </h5>
                    <div>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-check-circle text-success me-1"></i>
                            {{ $todayStats['reported'] }} Reported
                        </span>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-clock text-warning me-1"></i>
                            {{ $todayStats['pending'] }} Pending
                        </span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-exclamation-triangle text-danger me-1"></i>
                            {{ $todayStats['with_constraints'] }} Constraint
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    @if (count($todayTargets) > 0)
                        @foreach ($todayTargets as $index => $target)
                            <!-- Target Card -->
                            <div
                                class="card mb-3 border-{{ $target->critical_constraints > 0 ? 'danger' : ($target->active_constraints > 0 ? 'warning' : ($target->has_report ? 'success' : 'secondary')) }}">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="stat-icon primary me-3"
                                                    style="width: 40px; height: 40px; font-size: 18px;">
                                                    <i class="fas fa-tasks"></i>
                                                </div>
                                                <div>
                                                    <h5 class="mb-0">
                                                        {{ $target->activity_name }}
                                                        @if ($target->critical_constraints > 0)
                                                            <span class="badge bg-danger ms-2">CRITICAL</span>
                                                        @elseif($target->active_constraints > 0)
                                                            <span class="badge bg-warning ms-2">HAS CONSTRAINT</span>
                                                        @endif
                                                    </h5>
                                                    <small class="text-muted">
                                                        <i class="fas fa-code me-1"></i>{{ $target->activity_code }}
                                                        <span class="mx-2">|</span>
                                                        <i
                                                            class="fas fa-project-diagram me-1"></i>{{ $target->project_name }}
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="row g-2 mt-2">
                                                <div class="col-md-2">
                                                    <small class="text-muted d-block">Target</small>
                                                    <strong>{{ (int) $target->planned_qty }} {{ $target->unit }}</strong>
                                                </div>
                                                <div class="col-md-2">
                                                    <small class="text-muted d-block">Actual</small>
                                                    <strong
                                                        class="text-success">{{ number_format($target->actual_qty ?? 0, 2) }}
                                                        {{ $target->unit }}</strong>
                                                </div>
                                                <div class="col-md-2">
                                                    <small class="text-muted d-block">Progress</small>
                                                    <strong
                                                        class="text-info">{{ number_format($target->progress_percent ?? 0, 1) }}%</strong>
                                                </div>
                                                <div class="col-md-2">
                                                    <small class="text-muted d-block">Team</small>
                                                    <strong>{{ $target->assigned_team ?? '-' }}</strong>
                                                </div>
                                                <div class="col-md-4">
                                                    <small class="text-muted d-block">Status</small>
                                                    @php
                                                        $statusColors = [
                                                            'pending' => 'secondary',
                                                            'in_progress' => 'primary',
                                                            'completed' => 'success',
                                                            'delayed' => 'warning',
                                                            'blocked' => 'danger',
                                                        ];
                                                        $statusLabels = [
                                                            'pending' => 'Pending',
                                                            'in_progress' => 'In Progress',
                                                            'completed' => 'Completed',
                                                            'delayed' => 'Delayed',
                                                            'blocked' => 'Blocked',
                                                        ];
                                                        $color = $statusColors[$target->status] ?? 'secondary';
                                                        $label =
                                                            $statusLabels[$target->status] ?? ucfirst($target->status);
                                                    @endphp
                                                    <span
                                                        class="badge bg-{{ $color }} p-2">{{ $label }}</span>
                                                </div>
                                            </div>

                                            <!-- Tampilkan informasi constraint jika ada -->
                                            @if ($target->active_constraints > 0)
                                                <div class="mt-2 p-2 bg-light rounded">
                                                    <i
                                                        class="fas fa-exclamation-triangle text-{{ $target->critical_constraints > 0 ? 'danger' : 'warning' }} me-2"></i>
                                                    <small class="fw-bold">Active Constraint: </small>
                                                    <small>{{ ucfirst($target->constraint_category) }} -
                                                        {{ ucfirst($target->constraint_severity) }}</small>
                                                    @if ($target->critical_constraints > 0)
                                                        <span class="badge bg-danger ms-2">KRITIS</span>
                                                    @endif
                                                </div>
                                            @elseif($target->has_resolved_constraints ?? false)
                                                {{-- Tampilkan jika constraint sudah resolved --}}
                                                <div class="mt-2 p-2 bg-success-light rounded">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <small class="fw-bold">Constraint Resolved: </small>
                                                    <small>Kendala telah diselesaikan</small>
                                                    <span class="badge bg-success ms-2">SELESAI</span>
                                                </div>
                                            @endif

                                            @if ($target->notes)
                                                <div class="mt-2">
                                                    <i class="fas fa-sticky-note text-warning me-1"></i>
                                                    <small>{{ $target->notes }}</small>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="col-md-4 text-center">
                                            @if ($target->has_report)
                                                <div class="mb-2">
                                                    <span class="badge bg-success p-2">
                                                        <i class="fas fa-check-circle me-1"></i>Reported
                                                    </span>
                                                    <a href="{{ route('daily-actuals.edit', $target->report_id) }}"
                                                        class="btn btn-sm btn-outline-success ms-2">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            @else
                                                <div class="mb-2">
                                                    <span
                                                        class="badge bg-{{ $target->active_constraints > 0 ? 'warning' : 'secondary' }} p-2">
                                                        <i class="fas fa-clock me-1"></i>Pending
                                                    </span>
                                                    <a href="{{ route('daily-actuals.create-from-target', $target->id) }}"
                                                        class="btn btn-sm btn-{{ $target->active_constraints > 0 ? 'warning' : 'primary' }} ms-2">
                                                        <i class="fas fa-pen"></i> Report
                                                    </a>
                                                </div>
                                            @endif

                                            <div class="btn-group mt-1" role="group">
                                                <a href="{{ route('constraints.create-from-target', $target->id) }}"
                                                    class="btn btn-sm btn-outline-warning">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>Constraint
                                                </a>
                                                <a href="{{ route('daily-targets.show', $target->id) }}"
                                                    class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye me-1"></i>Detail
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if (!$loop->last)
                                <hr class="my-2">
                            @endif
                        @endforeach
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h5>No Targets for Today</h5>
                            <p class="text-muted">Please contact engineer/scheduler to create targets</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Targets -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-calendar-week me-2"></i>
                    Upcoming Targets (Next 7 Days)
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Project</th>
                                    <th>Activity</th>
                                    <th>Target</th>
                                    <th>Team</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($upcomingTargets as $target)
                                    <tr>
                                        <td>
                                            <span
                                                class="badge bg-{{ $target->days_left == 0 ? 'success' : 'secondary' }}">
                                                {{ date('d/m/Y', strtotime($target->target_date)) }}
                                            </span>
                                        </td>
                                        <td>{{ $target->project_name }}</td>
                                        <td>
                                            <strong>{{ $target->activity_code }}</strong><br>
                                            <small>{{ $target->activity_name }}</small>
                                        </td>
                                        <td>{{ (int) $target->planned_qty }} {{ $target->unit }}</td>
                                        <td>{{ $target->assigned_team ?? '-' }}</td>
                                        <td>
                                            <span
                                                class="badge bg-{{ $target->status == 'pending' ? 'warning' : 'primary' }}">
                                                {{ ucfirst($target->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <p class="text-muted mb-0">No upcoming targets in the next 7 days</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-history me-2"></i>
                    Recent Reports
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table datatable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Activity</th>
                                    <th>Target</th>
                                    <th>Actual</th>
                                    <th>Progress</th>
                                    <th>Achievement</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentReports as $report)
                                    @php
                                        $achievement =
                                            $report->planned_qty > 0
                                                ? ($report->actual_qty / $report->planned_qty) * 100
                                                : 0;
                                    @endphp
                                    <tr>
                                        <td>{{ date('d/m/Y', strtotime($report->target_date)) }}</td>
                                        <td>{{ $report->activity_name }}</td>
                                        <td class="text-end">{{ (int) $report->planned_qty }}</td>
                                        <td class="text-end">{{ number_format($report->actual_qty, 2) }}</td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-{{ $report->progress_percent >= 100 ? 'success' : 'primary' }}"
                                                    style="width: {{ $report->progress_percent }}%">
                                                    {{ number_format($report->progress_percent, 1) }}%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($achievement >= 100)
                                                <span
                                                    class="badge bg-success">{{ number_format($achievement, 1) }}%</span>
                                            @elseif($achievement >= 80)
                                                <span
                                                    class="badge bg-warning">{{ number_format($achievement, 1) }}%</span>
                                            @else
                                                <span class="badge bg-danger">{{ number_format($achievement, 1) }}%</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('daily-targets.show', $report->target_id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <p class="text-muted mb-0">No reports found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Constraints -->
    <!-- Constraints Section with Tabs -->
    <!-- Constraints Section with Tabs -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#active-constraints">
                                <i class="fas fa-exclamation-circle me-1"></i>Active Constraints
                                @if (isset($recentConstraints) && count($recentConstraints) > 0)
                                    <span class="badge bg-danger ms-1">{{ count($recentConstraints) }}</span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#resolved-constraints">
                                <i class="fas fa-check-circle me-1"></i>Resolved Constraints
                                @if (isset($resolvedConstraints) && count($resolvedConstraints) > 0)
                                    <span class="badge bg-success ms-1">{{ count($resolvedConstraints) }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <!-- Active Constraints Tab -->
                        <div class="tab-pane active" id="active-constraints">
                            @if (isset($recentConstraints) && count($recentConstraints) > 0)
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Category</th>
                                                <th>Description</th>
                                                <th>Severity</th>
                                                <th>Days Open</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($recentConstraints as $constraint)
                                                <tr>
                                                    <td>
                                                        @php
                                                            $catColors = [
                                                                'material' => 'secondary',
                                                                'manpower' => 'primary',
                                                                'equipment' => 'info',
                                                                'weather' => 'warning',
                                                                'tools' => 'secondary',
                                                                'information' => 'info',
                                                                'safety' => 'success',
                                                                'space' => 'dark',
                                                                'other' => 'secondary',
                                                            ];
                                                            $catColor =
                                                                $catColors[$constraint->category] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge bg-{{ $catColor }}">
                                                            {{ ucfirst($constraint->category) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $constraint->description }}</td>
                                                    <td>
                                                        @php
                                                            $sevColors = [
                                                                'critical' => 'danger',
                                                                'high' => 'warning',
                                                                'medium' => 'info',
                                                                'low' => 'secondary',
                                                            ];
                                                            $sevColor =
                                                                $sevColors[$constraint->severity] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge bg-{{ $sevColor }}">
                                                            {{ ucfirst($constraint->severity) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $constraint->days_open }} days</td>
                                                    <td>
                                                        @php
                                                            $statusColors = [
                                                                'open' => 'warning',
                                                                'in_progress' => 'primary',
                                                                'resolved' => 'success',
                                                            ];
                                                            $statusColor =
                                                                $statusColors[$constraint->status] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge bg-{{ $statusColor }}">
                                                            {{ ucfirst(str_replace('_', ' ', $constraint->status)) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('constraints.show', $constraint->id) }}"
                                                            class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-end mt-2">
                                    <a href="{{ route('constraints.index', ['status' => 'open']) }}"
                                        class="btn btn-sm btn-outline-warning">
                                        <i class="fas fa-external-link-alt me-1"></i>View All Active Constraints
                                    </a>
                                </div>
                            @else
                                <div class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <p class="text-muted mb-0">No active constraints</p>
                                </div>
                            @endif
                        </div>

                        <!-- Resolved Constraints Tab -->
                        <div class="tab-pane fade" id="resolved-constraints">
                            @if (isset($resolvedConstraints) && count($resolvedConstraints) > 0)
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date Resolved</th>
                                                <th>Activity</th>
                                                <th>Category</th>
                                                <th>Severity</th>
                                                <th>Resolution</th>
                                                <th>Resolved By</th>
                                                <th>Days to Resolve</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($resolvedConstraints as $constraint)
                                                <tr>
                                                    <td>{{ date('d/m/Y', strtotime($constraint->resolved_at)) }}</td>
                                                    <td>
                                                        <strong>{{ $constraint->activity_code }}</strong><br>
                                                        <small>{{ $constraint->activity_name }}</small>
                                                    </td>
                                                    <td>
                                                        @php
                                                            $catColors = [
                                                                'material' => 'secondary',
                                                                'manpower' => 'primary',
                                                                'equipment' => 'info',
                                                                'weather' => 'warning',
                                                                'tools' => 'secondary',
                                                                'information' => 'info',
                                                                'safety' => 'success',
                                                                'space' => 'dark',
                                                                'other' => 'secondary',
                                                            ];
                                                            $catColor =
                                                                $catColors[$constraint->category] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge bg-{{ $catColor }}">
                                                            {{ ucfirst($constraint->category) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @php
                                                            $sevColors = [
                                                                'critical' => 'danger',
                                                                'high' => 'warning',
                                                                'medium' => 'info',
                                                                'low' => 'secondary',
                                                            ];
                                                            $sevColor =
                                                                $sevColors[$constraint->severity] ?? 'secondary';
                                                        @endphp
                                                        <span class="badge bg-{{ $sevColor }}">
                                                            {{ ucfirst($constraint->severity) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small>{{ Str::limit($constraint->resolution, 50) }}</small>
                                                    </td>
                                                    <td>{{ $constraint->resolved_by_name ?? 'System' }}</td>
                                                    <td>{{ $constraint->resolution_days }} days</td>
                                                    <td>
                                                        <a href="{{ route('constraints.show', $constraint->id) }}"
                                                            class="btn btn-sm btn-outline-info">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-end mt-2">
                                    <a href="{{ route('constraints.index', ['status' => 'resolved']) }}"
                                        class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-external-link-alt me-1"></i>View All Resolved Constraints
                                    </a>
                                </div>
                            @else
                                <div class="text-center py-4">
                                    <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                                    <p class="text-muted mb-0">No resolved constraints yet</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    {{-- resources/views/dashboard/foreman.blade.php --}}
    {{-- Di bagian Quick Actions, tambahkan tombol untuk Resolved Constraints --}}

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-bolt me-2"></i>
                    Quick Actions
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <!-- Existing buttons -->
                        <div class="col-md-3">
                            <a href="{{ route('daily-targets.index', ['date' => date('Y-m-d')]) }}"
                                class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-calendar-day fa-2x mb-2"></i>
                                <div>Today's Targets</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('daily-targets.index') }}" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                                <div>All Targets</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('constraints.index') }}" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                <div>My Constraints</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('constraints.index', ['status' => 'resolved']) }}"
                                class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-check-double fa-2x mb-2"></i>
                                <div>Resolved History</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .stat-icon.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-icon.success {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }

        .stat-icon.danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .stat-icon.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            if ($('.datatable').length > 0 && !$.fn.DataTable.isDataTable('.datatable')) {
                $('.datatable').DataTable({
                    language: {
                        "emptyTable": "No data available",
                        "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                        "infoEmpty": "Showing 0 to 0 of 0 entries",
                        "infoFiltered": "(filtered from _MAX_ total entries)",
                        "lengthMenu": "Show _MENU_ entries",
                        "search": "Search:",
                        "zeroRecords": "No matching records found",
                        "paginate": {
                            "first": "First",
                            "last": "Last",
                            "next": "Next",
                            "previous": "Previous"
                        }
                    },
                    pageLength: 5,
                    order: [
                        [0, 'desc']
                    ]
                });
            }
        });
    </script>
@endpush
