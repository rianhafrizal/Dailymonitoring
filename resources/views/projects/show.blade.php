{{-- resources/views/projects/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Proyek')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">{{ $project->name }}</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-code me-2"></i>{{ $project->code }}
                            <span class="mx-2">|</span>
                            <i class="fas fa-map-marker-alt me-2"></i>{{ $project->location ?? 'Lokasi tidak ditentukan' }}
                        </p>
                    </div>
                </div>
                <div>
                    <span
                        class="badge bg-{{ $project->status == 'active' ? 'success' : ($project->status == 'completed' ? 'info' : 'warning') }} p-3">
                        {{ strtoupper($project->status) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-value">{{ $stats->total_activities ?? 0 }}</div>
                <div class="stat-label">Total Aktivitas</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value">{{ $stats->completed_activities ?? 0 }}</div>
                <div class="stat-label">Selesai</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="stat-value">{{ $stats->in_progress_activities ?? 0 }}</div>
                <div class="stat-label">Dalam Proses</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-value">{{ $stats->delayed_activities ?? 0 }}</div>
                <div class="stat-label">Terlambat</div>
            </div>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-line me-2"></i>
                    Progress Proyek
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Overall Progress</span>
                        <span class="fw-bold">{{ number_format($stats->avg_progress ?? 0, 2) }}%</span>
                    </div>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                            style="width: {{ $stats->avg_progress ?? 0 }}%">
                            {{ number_format($stats->avg_progress ?? 0, 2) }}%
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Aktivitas -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-list me-2"></i>
                        Daftar Aktivitas
                    </span>
                    <a href="{{ route('activities.create', ['project_id' => $project->id]) }}"
                        class="btn btn-sm btn-light">
                        <i class="fas fa-plus-circle me-1"></i>Tambah Aktivitas
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table datatable">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Aktivitas</th>
                                    <th>Unit</th>
                                    <th>Target Total</th>
                                    <th>Aktual Total</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activities as $activity)
                                    <tr>
                                        <td><strong>{{ $activity->code }}</strong></td>
                                        <td>{{ $activity->name }}</td>
                                        <td>{{ $activity->unit }}</td>
                                        <td>{{ number_format($activity->planned_qty_total, 2) }}</td>
                                        <td>{{ number_format($activity->actual_qty_total, 2) }}</td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-{{ $activity->progress_percent >= 100 ? 'success' : 'primary' }}"
                                                    style="width: {{ $activity->progress_percent }}%">
                                                    {{ number_format($activity->progress_percent, 2) }}%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                class="badge bg-{{ $activity->status == 'completed' ? 'success' : ($activity->status == 'in_progress' ? 'primary' : ($activity->status == 'delayed' ? 'danger' : 'secondary')) }}">
                                                {{ ucfirst(str_replace('_', ' ', $activity->status)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('activities.show', $activity->id) }}"
                                                class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('activities.edit', $activity->id) }}"
                                                class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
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
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <a href="{{ route('projects.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
            <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-warning">
                <i class="fas fa-edit me-2"></i>Edit Proyek
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.datatable').DataTable();
        });
    </script>
@endpush
