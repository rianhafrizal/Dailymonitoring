{{-- resources/views/dashboard/admin.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard Admin')

@push('styles')
    <style>
        /* Existing styles... */

        /* Weekly Plan Section */
        .progress-sm {
            height: 4px;
        }

        .badge-pill {
            padding: 0.35rem 0.65rem;
        }

        .card-header-tabs {
            margin-bottom: -1rem;
        }

        .constraint-progress {
            display: flex;
            height: 4px;
            overflow: hidden;
            background-color: #e9ecef;
            border-radius: 2px;
        }

        .constraint-progress-bar {
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            transition: width 0.6s ease;
        }

        .border-left-success {
            border-left: 4px solid #28a745;
        }

        .border-left-warning {
            border-left: 4px solid #ffc107;
        }

        .border-left-danger {
            border-left: 4px solid #dc3545;
        }

        .border-left-info {
            border-left: 4px solid #17a2b8;
        }
    </style>
@endpush

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon primary me-3">
                    <i class="fas fa-tachometer-alt"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Dashboard Admin</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-calendar-alt me-2"></i>
                        {{ date('l, d F Y') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards dengan Link -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <a href="{{ route('projects.index') }}" class="text-decoration-none">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div class="stat-value">{{ $stats->total_projects ?? 0 }}</div>
                    <div class="stat-label">Total Proyek</div>
                    <div class="mt-2">
                        <span class="badge bg-primary">
                            <i class="fas fa-arrow-right me-1"></i>Lihat Semua
                        </span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ route('activities.index') }}" class="text-decoration-none">
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="stat-value">{{ $stats->total_activities ?? 0 }}</div>
                    <div class="stat-label">Total Aktivitas</div>
                    <div class="mt-2">
                        <span class="badge bg-success">
                            <i class="fas fa-arrow-right me-1"></i>Lihat Semua
                        </span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ route('users.index', ['role' => 'foreman']) }}" class="text-decoration-none">
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value">{{ $stats->total_foremen ?? 0 }}</div>
                    <div class="stat-label">Foreman Aktif</div>
                    <div class="mt-2">
                        <span class="badge bg-info">
                            <i class="fas fa-arrow-right me-1"></i>Lihat Semua
                        </span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="{{ route('constraints.index', ['status' => 'open']) }}" class="text-decoration-none">
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-value">{{ $stats->open_constraints ?? 0 }}</div>
                    <div class="stat-label">Kendala Aktif</div>
                    <div class="mt-2">
                        <span class="badge bg-warning">
                            <i class="fas fa-arrow-right me-1"></i>Lihat Semua
                        </span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Critical Constraints Alert -->
    @if (($stats->critical_constraints ?? 0) > 0)
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <strong>Perhatian!</strong> Terdapat {{ $stats->critical_constraints }} kendala kritis yang memerlukan
            penanganan segera.
            <a href="{{ route('constraints.index', ['severity' => 'critical', 'status' => 'open']) }}" class="alert-link">
                Lihat Detail
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-chart-line me-2"></i>
                        Progress Proyek
                    </span>
                    <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt me-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Proyek</th>
                                    <th>Progress</th>
                                    <th>Aktivitas</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($projectProgress as $project)
                                    <tr>
                                        <td>
                                            <strong>{{ $project->code }}</strong><br>
                                            <small>{{ $project->name }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1" style="height: 8px;">
                                                    <div class="progress-bar bg-primary"
                                                        style="width: {{ $project->overall_progress_percent }}%"></div>
                                                </div>
                                                <span
                                                    class="ms-2">{{ number_format($project->overall_progress_percent, 1) }}%</span>
                                            </div>
                                        </td>
                                        <td>{{ $project->total_activities }}</td>
                                        <td>
                                            <span
                                                class="badge bg-{{ $project->overall_progress_percent >= 100 ? 'success' : 'primary' }}">
                                                {{ $project->overall_progress_percent >= 100 ? 'Selesai' : 'Berjalan' }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('projects.show', $project->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-chart-pie me-2"></i>
                    Status Aktivitas
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="200"></canvas>
                    <div class="mt-3">
                        @foreach ($chartData['labels'] as $index => $label)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span>
                                    <span class="badge"
                                        style="background-color: {{ $chartData['colors'][$index] }}; width: 12px; height: 12px; display: inline-block; border-radius: 50%;"></span>
                                    {{ $label }}
                                </span>
                                <span class="fw-bold">{{ $chartData['data'][$index] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-history me-2"></i>
                        Laporan 7 Hari Terakhir
                    </span>
                    <a href="{{ route('daily-targets.index') }}" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt me-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Proyek</th>
                                    <th>Aktivitas</th>
                                    <th>Tanggal</th>
                                    <th>Foreman</th>
                                    <th>Status</th>
                                    <th>Kendala</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentActivities as $activity)
                                    <tr>
                                        <td>{{ $activity->project_name }}</td>
                                        <td>{{ $activity->activity_name }}</td>
                                        <td>{{ date('d/m/Y', strtotime($activity->target_date)) }}</td>
                                        <td>{{ $activity->foreman_name }}</td>
                                        <td>
                                            @if ($activity->report_status == 'reported')
                                                <span class="badge bg-success">Sudah Lapor</span>
                                            @else
                                                <span class="badge bg-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($activity->active_constraints > 0)
                                                <span class="badge bg-danger">{{ $activity->active_constraints }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('daily-targets.show', $activity->target_id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Kendala Aktif -->
            <div class="card">
                <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Kendala Aktif
                    </span>
                    <a href="{{ route('constraints.index', ['status' => 'open']) }}" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt me-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($activeConstraints as $constraint)
                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="mb-1">
                                            <span
                                                class="badge bg-{{ $constraint->severity == 'critical' ? 'danger' : 'warning' }}">
                                                {{ ucfirst($constraint->severity) }}
                                            </span>
                                            <span class="badge bg-secondary">{{ ucfirst($constraint->category) }}</span>
                                        </div>
                                        <p class="mb-1">{{ $constraint->description }}</p>
                                        <small class="text-muted">
                                            <i class="fas fa-project-diagram me-1"></i>{{ $constraint->project_name }}
                                            <br>
                                            <i class="fas fa-user me-1"></i>{{ $constraint->foreman_name }}
                                            <br>
                                            <i class="fas fa-clock me-1"></i>{{ $constraint->days_open }} hari
                                        </small>
                                    </div>
                                    <a href="{{ route('constraints.show', $constraint->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <p class="text-muted mb-0">Tidak ada kendala aktif</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Foreman Performance -->
            <div class="card mt-4">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-trophy me-2"></i>
                        Performa Foreman
                    </span>
                    <a href="{{ route('users.index', ['role' => 'foreman']) }}" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt me-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @foreach ($foremanPerformance as $foreman)
                            <div class="list-group-item px-3 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>{{ $foreman->foreman_name }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $foreman->project_name }}</small>
                                    </div>
                                    <div class="text-end">
                                        <span
                                            class="badge bg-{{ $foreman->avg_achievement >= 90 ? 'success' : ($foreman->avg_achievement >= 75 ? 'warning' : 'danger') }}">
                                            {{ number_format($foreman->avg_achievement, 1) }}%
                                        </span>
                                        <br>
                                        <small>{{ $foreman->total_reports }} laporan</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-bolt me-2"></i>
                    Quick Actions
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('projects.create') }}" class="btn btn-outline-primary btn-lg text-start">
                            <i class="fas fa-plus-circle me-2"></i>
                            Buat Proyek Baru
                        </a>
                        <a href="{{ route('daily-targets.index', ['date' => date('Y-m-d')]) }}"
                            class="btn btn-outline-success btn-lg text-start">
                            <i class="fas fa-clipboard-check me-2"></i>
                            Review Laporan Hari Ini
                        </a>
                        <a href="{{ route('constraints.index', ['status' => 'open']) }}"
                            class="btn btn-outline-warning btn-lg text-start">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            Kelola Kendala ({{ $stats->open_constraints ?? 0 }})
                        </a>
                        <a href="{{ route('activities.create') }}" class="btn btn-outline-info btn-lg text-start">
                            <i class="fas fa-chart-pie me-2"></i>
                            Tambah Aktivitas Baru
                        </a>
                        <a href="{{ route('export.daily') }}" class="btn btn-outline-secondary btn-lg text-start">
                            <i class="fas fa-file-export me-2"></i>
                            Export Laporan
                        </a>
                        <button type="button" class="btn btn-outline-danger w-100 py-3" data-bs-toggle="modal"
                            data-bs-target="#pdfModal">
                            <i class="fas fa-file-pdf fa-2x mb-2"></i>
                            <div>Export PDF</div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================= -->
    <!-- DASHBOARD WEEKLY (DAILY TARGET & ACTUAL) -->
    <!-- ============================================= -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-calendar-week me-2"></i>
                        Ringkasan Mingguan ({{ date('d M', strtotime('monday this week')) }} -
                        {{ date('d M Y', strtotime('sunday this week')) }})
                    </h5>
                    <div>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-bullseye me-1"></i>Target: {{ $weeklySummary->total_targets ?? 0 }}
                        </span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-check-circle me-1 text-success"></i>Laporan:
                            {{ $weeklySummary->total_reports ?? 0 }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Weekly Summary Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="card bg-light border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Total Target</h6>
                                            <h3 class="mb-0">{{ $weeklySummary->total_targets ?? 0 }}</h3>
                                        </div>
                                        <div class="stat-icon primary" style="width: 45px; height: 45px;">
                                            <i class="fas fa-bullseye"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Laporan Masuk</h6>
                                            <h3 class="mb-0">{{ $weeklySummary->total_reports ?? 0 }}</h3>
                                        </div>
                                        <div class="stat-icon success" style="width: 45px; height: 45px;">
                                            <i class="fas fa-clipboard-check"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Pencapaian</h6>
                                            <h3 class="mb-0">
                                                {{ number_format($weeklySummary->achievement_rate ?? 0, 1) }}%</h3>
                                        </div>
                                        <div class="stat-icon warning" style="width: 45px; height: 45px;">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-muted mb-1">Target dengan Kendala</h6>
                                            <h3 class="mb-0">{{ $weeklySummary->targets_with_constraints ?? 0 }}</h3>
                                        </div>
                                        <div class="stat-icon danger" style="width: 45px; height: 45px;">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Breakdown Chart -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="fw-bold mb-3">
                                        <i class="fas fa-chart-bar me-2 text-primary"></i>
                                        Breakdown Harian (Target vs Aktual)
                                    </h6>
                                    <canvas id="weeklyChart" height="100"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Weekly Project Performance -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="fw-bold mb-3">
                                <i class="fas fa-project-diagram me-2 text-success"></i>
                                Performa Proyek Minggu Ini
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Proyek</th>
                                            <th class="text-center">Target</th>
                                            <th class="text-center">Laporan</th>
                                            <th class="text-center">Progress</th>
                                            <th class="text-center">Pencapaian</th>
                                            <th class="text-center">Kendala</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($weeklyProjectPerformance as $project)
                                            <tr>
                                                <td>
                                                    <strong>{{ $project->code }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $project->project_name }}</small>
                                                </td>
                                                <td class="text-center">{{ $project->total_targets }}</td>
                                                <td class="text-center">
                                                    <span
                                                        class="badge bg-success">{{ $project->completed_targets }}</span>
                                                    / {{ $project->total_targets }}
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress flex-grow-1" style="height: 6px;">
                                                            <div class="progress-bar bg-primary"
                                                                style="width: {{ $project->achievement_rate }}%"></div>
                                                        </div>
                                                        <span
                                                            class="ms-2">{{ number_format($project->achievement_rate, 1) }}%</span>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <span
                                                        class="badge bg-{{ $project->achievement_rate >= 90 ? 'success' : ($project->achievement_rate >= 70 ? 'warning' : 'danger') }}">
                                                        {{ number_format($project->achievement_rate, 1) }}%
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    @if ($project->targets_with_constraints > 0)
                                                        <span
                                                            class="badge bg-danger">{{ $project->targets_with_constraints }}</span>
                                                    @else
                                                        <span class="badge bg-secondary">0</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-3">
                                                    <p class="text-muted mb-0">Tidak ada data proyek untuk minggu ini</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Foreman Performance & Constraints Stats -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <h6 class="fw-bold mb-3">
                                        <i class="fas fa-users me-2 text-info"></i>
                                        Performa Foreman Minggu Ini
                                    </h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Foreman</th>
                                                    <th class="text-center">Target</th>
                                                    <th class="text-center">Lapor</th>
                                                    <th class="text-center">Rate</th>
                                                    <th class="text-center">Pencapaian</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($weeklyForemanPerformance as $foreman)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $foreman->foreman_name }}</strong>
                                                            <br>
                                                            <small class="text-muted">{{ $foreman->project_code }}</small>
                                                        </td>
                                                        <td class="text-center">{{ $foreman->assigned_targets }}</td>
                                                        <td class="text-center">{{ $foreman->submitted_reports }}</td>
                                                        <td class="text-center">
                                                            <span
                                                                class="badge bg-{{ $foreman->report_rate >= 80 ? 'success' : 'warning' }}">
                                                                {{ number_format($foreman->report_rate, 1) }}%
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <span
                                                                class="badge bg-{{ $foreman->achievement_rate >= 90 ? 'success' : ($foreman->achievement_rate >= 70 ? 'warning' : 'danger') }}">
                                                                {{ number_format($foreman->achievement_rate, 1) }}%
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center py-2">
                                                            <small class="text-muted">Tidak ada data foreman</small>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <h6 class="fw-bold mb-3">
                                        <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                                        Kendala Minggu Ini per Kategori
                                    </h6>
                                    @forelse($weeklyConstraintStats as $stat)
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    @php
                                                        $icons = [
                                                            'tools' => '🔧',
                                                            'information' => '📄',
                                                            'material' => '🧱',
                                                            'manpower' => '👥',
                                                            'equipment' => '🚜',
                                                            'safety' => '🛡️',
                                                            'space' => '📐',
                                                        ];
                                                        $icon = $icons[$stat->category] ?? '📌';
                                                    @endphp
                                                    {{ $icon }} {{ ucfirst($stat->category) }}
                                                    <span class="badge bg-secondary ms-2">{{ $stat->total }}</span>
                                                </span>
                                                <span>
                                                    <span class="badge bg-danger">{{ $stat->critical }}</span>
                                                    <span class="badge bg-warning">{{ $stat->high }}</span>
                                                    <span class="badge bg-info">{{ $stat->medium }}</span>
                                                    <span class="badge bg-secondary">{{ $stat->low }}</span>
                                                </span>
                                            </div>
                                            <div class="progress mt-1" style="height: 4px;">
                                                @php
                                                    $total = $stat->total;
                                                    $criticalPct = $total > 0 ? ($stat->critical / $total) * 100 : 0;
                                                    $highPct = $total > 0 ? ($stat->high / $total) * 100 : 0;
                                                    $mediumPct = $total > 0 ? ($stat->medium / $total) * 100 : 0;
                                                @endphp
                                                <div class="progress-bar bg-danger" style="width: {{ $criticalPct }}%">
                                                </div>
                                                <div class="progress-bar bg-warning" style="width: {{ $highPct }}%">
                                                </div>
                                                <div class="progress-bar bg-info" style="width: {{ $mediumPct }}%">
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-muted text-center py-3">Tidak ada kendala minggu ini</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Export PDF -->
    <div class="modal fade" id="pdfModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-file-pdf me-2"></i>Export Laporan PDF
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="exportForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Jenis Laporan</label>
                            <select class="form-select" name="report_type" id="report_type">
                                <option value="daily">📅 Laporan Harian</option>
                                <option value="weekly">📆 Laporan Mingguan</option>
                                <option value="monthly">📊 Laporan Bulanan</option>
                                <option value="progress">📈 Progress Proyek</option>
                            </select>
                        </div>

                        <div class="row mb-3" id="dateRange">
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" id="start_date"
                                    value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="end_date" id="end_date"
                                    value="{{ date('Y-m-d') }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Pilih Proyek</label>
                            <select class="form-select" name="project_id" id="project_id">
                                @foreach ($projects ?? [] as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }} ({{ $project->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>Laporan akan di-download dalam format PDF</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" onclick="exportPDF()">
                        <i class="fas fa-download me-2"></i>Download PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Weekly Chart
        @if (isset($dailyBreakdown) && count($dailyBreakdown) > 0)
            var ctxWeekly = document.getElementById('weeklyChart').getContext('2d');
            var dailyData = @json($dailyBreakdown);

            new Chart(ctxWeekly, {
                type: 'bar',
                data: {
                    labels: dailyData.map(item => item.day_name_id),
                    datasets: [{
                        label: 'Target',
                        data: dailyData.map(item => item.planned_qty),
                        backgroundColor: '#4299e1',
                        borderRadius: 6
                    }, {
                        label: 'Aktual',
                        data: dailyData.map(item => item.actual_qty),
                        backgroundColor: '#48bb78',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Jumlah'
                            }
                        }
                    }
                }
            });
        @endif 
        function exportPDF() {
            const reportType = $('#report_type').val();
            const projectId = $('#project_id').val();
            const startDate = $('#start_date').val();
            const endDate = $('#end_date').val();

            // Validasi
            if (!projectId) {
                Swal.fire('Error', 'Pilih proyek terlebih dahulu', 'error');
                return;
            }

            // Tampilkan loading
            Swal.fire({
                title: 'Menggenerate PDF...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '{{ route('pdf.generate') }}',
                method: 'POST',
                data: {
                    report_type: reportType,
                    project_id: projectId,
                    start_date: startDate,
                    end_date: endDate,
                    _token: '{{ csrf_token() }}'
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(response) {
                    Swal.close();

                    // Download file
                    var blob = new Blob([response], {
                        type: 'application/pdf'
                    });
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = reportType + '_report_' + new Date().toISOString().split('T')[0] + '.pdf';
                    link.click();

                    // Tutup modal
                    $('#pdfModal').modal('hide');

                    Swal.fire('Sukses', 'Laporan PDF berhasil di-download', 'success');
                },
                error: function(xhr) {
                    Swal.close();
                    Swal.fire('Error', 'Gagal generate PDF: ' + xhr.responseText, 'error');
                }
            });
        }

        // Tampilkan/sembunyikan date range berdasarkan jenis laporan
        $('#report_type').change(function() {
            const type = $(this).val();
            if (type === 'progress') {
                $('#dateRange').hide();
            } else {
                $('#dateRange').show();
            }
        });

        $(document).ready(function() {
            // Status Chart
            var ctx = document.getElementById('statusChart').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: @json($chartData['labels']),
                    datasets: [{
                        data: @json($chartData['data']),
                        backgroundColor: @json($chartData['colors']),
                        borderWidth: 0,
                        hoverOffset: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.raw + '%';
                                }
                            }
                        }
                    }
                }
            });

            // Auto refresh data setiap 60 detik (opsional)
            setInterval(function() {
                $.get('{{ route('dashboard.realtime') }}', function(data) {
                    // Update stats
                    $('.stat-value').each(function(index) {
                        // Logic update stats
                    });

                    // Update constraints list
                    // Logic update constraints
                });
            }, 60000);
        });

        function viewReport(targetId) {
            window.location.href = `/daily-targets/${targetId}`;
        }
    </script>
@endpush
