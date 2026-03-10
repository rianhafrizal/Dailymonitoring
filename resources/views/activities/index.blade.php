{{-- resources/views/activities/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Aktivitas')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Daftar Aktivitas</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-clipboard-list me-2"></i>
                            Kelola semua aktivitas proyek
                        </p>
                    </div>

                </div>
                <div>
                    <a href="{{ route('activities.create') }}" class="btn btn-success">
                        <i class="fas fa-plus-circle me-2"></i>Tambah Aktivitas
                    </a>
                    <a href="{{ route('daily-targets.create') }}" class="btn btn-primary">
                        <i class="fas fa-calendar-plus me-2"></i>Buat Target Harian
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('activities.index') }}" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Filter Proyek</label>
                            <select name="project_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Proyek</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}"
                                        {{ request('project_id') == $project->id ? 'selected' : '' }}>
                                        {{ $project->code }} - {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <a href="{{ route('activities.index') }}" class="btn btn-secondary">
                                <i class="fas fa-sync-alt me-2"></i>Reset Filter
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list me-2"></i>
            Data Aktivitas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table datatable">
                    <thead>
                        <tr>
                            <th>Proyek</th>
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
                        @forelse($activities as $activity)
                            <tr>
                                <td>
                                    <span class="badge bg-info">
                                        {{ $activity->project_code }}
                                    </span>
                                </td>
                                <td><strong>{{ $activity->code }}</strong></td>
                                <td>{{ $activity->name }}</td>
                                <td>{{ $activity->unit }}</td>
                                <td>{{ number_format($activity->planned_qty_total, 2) }}</td>
                                <td>{{ number_format($activity->actual_qty_total, 2) }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar bg-{{ $activity->progress_percent >= 100 ? 'success' : 'primary' }}"
                                                style="width: {{ $activity->progress_percent }}%"></div>
                                        </div>
                                        <span
                                            class="ms-2 small">{{ number_format($activity->progress_percent, 1) }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <span
                                        class="badge bg-{{ $activity->status == 'completed'
                                            ? 'success'
                                            : ($activity->status == 'in_progress'
                                                ? 'primary'
                                                : ($activity->status == 'delayed'
                                                    ? 'danger'
                                                    : 'secondary')) }}">
                                        {{ ucfirst(str_replace('_', ' ', $activity->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('activities.show', $activity->id) }}" class="btn btn-sm btn-info"
                                            title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('activities.edit', $activity->id) }}"
                                            class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger"
                                            onclick="confirmDelete('{{ route('activities.destroy', $activity->id) }}')"
                                            title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada data aktivitas</p>
                                    <a href="{{ route('activities.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus-circle me-2"></i>Tambah Aktivitas Pertama
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.datatable').DataTable({

            });
        });
    </script>
@endpush
