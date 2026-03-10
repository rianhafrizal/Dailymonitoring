{{-- resources/views/daily-targets/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Target Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Target Harian</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            Tanggal: {{ date('d/m/Y', strtotime($date)) }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('daily-targets.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>
                    Tambah Target
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('daily-targets.index') }}" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Pilih Tanggal</label>
                            <input type="date" name="date" class="form-control" value="{{ $date }}"
                                onchange="this.form.submit()">
                        </div>
                        @if (Auth::user()->role != 'foreman')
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
                        @endif
                        <div class="col-md-4 d-flex align-items-end">
                            <a href="{{ route('daily-targets.index') }}" class="btn btn-secondary">
                                <i class="fas fa-sync-alt me-2"></i>Reset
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
            Data Target Harian
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table datatable">
                    <thead>
                        <tr>
                            <th>Proyek</th>
                            <th>Aktivitas</th>
                            <th>Foreman</th>
                            <th>Tim</th>
                            <th>Target</th>
                            <th>Aktual</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($targets as $target)
                            <tr>
                                <td>
                                    <span class="badge bg-info">{{ $target->project_name ?? $target->project_name }}</span>
                                </td>
                                <td>
                                    <strong>{{ $target->activity_code }}</strong><br>
                                    <small>{{ $target->activity_name }}</small>
                                </td>
                                <td>{{ $target->foreman_name ?? Auth::user()->name }}</td>
                                <td>{{ $target->assigned_team ?? '-' }}</td>
                                <td class="text-end">{{ number_format($target->planned_qty, 2) }} {{ $target->unit }}</td>
                                <td class="text-end">{{ number_format($target->actual_qty ?? 0, 2) }} {{ $target->unit }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-{{ ($target->progress_percent ?? 0) >= 100 ? 'success' : 'primary' }}"
                                                style="width: {{ $target->progress_percent ?? 0 }}%"></div>
                                        </div>
                                        <span
                                            class="ms-2 small">{{ number_format($target->progress_percent ?? 0, 1) }}%</span>
                                    </div>
                                </td>
                                <td>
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
                                        $label = $statusLabels[$target->status] ?? ucfirst($target->status);
                                    @endphp
                                    <span class="badge bg-{{ $color }}">{{ $label }}</span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @php
                                            $hasReport = !is_null($target->actual_id ?? null);
                                            $isForeman = Auth::user()->role == 'foreman';
                                            $isAdminOrEngineer = in_array(Auth::user()->role, [
                                                'admin',
                                                'engineer',
                                                'scheduler',
                                            ]);
                                        @endphp

                                        @if ($isForeman && !$hasReport && $target->status == 'pending')
                                            <a href="{{ route('daily-actuals.create-from-target', $target->id) }}"
                                                class="btn btn-sm btn-success" title="Input Laporan">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                        @endif

                                        @if ($hasReport)
                                            <a href="{{ route('daily-actuals.edit', $target->actual_id) }}"
                                                class="btn btn-sm btn-info" title="Edit Laporan">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endif

                                        <a href="{{ route('daily-targets.show', $target->id) }}"
                                            class="btn btn-sm btn-primary" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        @if ($isAdminOrEngineer && !$hasReport)
                                            <a href="{{ route('daily-targets.edit', $target->id) }}"
                                                class="btn btn-sm btn-warning" title="Edit Target">
                                                <i class="fas fa-pencil-alt"></i>
                                            </a>
                                        @endif

                                        @if ($isAdminOrEngineer)
                                            <button type="button" class="btn btn-sm btn-danger"
                                                onclick="confirmDelete('{{ route('daily-targets.destroy', $target->id) }}')"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Tidak ada target untuk tanggal
                                        {{ date('d/m/Y', strtotime($date)) }}</p>
                                    <a href="{{ route('daily-targets.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus-circle me-2"></i>Buat Target Baru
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
            if ($('.datatable').length > 0 && !$.fn.DataTable.isDataTable('.datatable')) {
                $('.datatable').DataTable({
                    language: {
                        "emptyTable": "Tidak ada data yang tersedia",
                        "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                        "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
                        "infoFiltered": "(disaring dari _MAX_ entri keseluruhan)",
                        "lengthMenu": "Tampilkan _MENU_ entri",
                        "search": "Cari:",
                        "zeroRecords": "Tidak ditemukan data yang sesuai",
                        "paginate": {
                            "first": "Pertama",
                            "last": "Terakhir",
                            "next": "Selanjutnya",
                            "previous": "Sebelumnya"
                        }
                    },
                    pageLength: 10,
                    order: [
                        [0, 'asc']
                    ]
                });
            }
        });
    </script>
@endpush
