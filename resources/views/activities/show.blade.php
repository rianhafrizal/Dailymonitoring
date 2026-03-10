{{-- resources/views/activities/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Aktivitas')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">{{ $activity->name }}</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-code me-2"></i>{{ $activity->code }}
                            <span class="mx-2">|</span>
                            <i class="fas fa-project-diagram me-2"></i>{{ $activity->project_name }}
                            ({{ $activity->project_code }})
                            <span class="mx-2">|</span>
                            <i class="fas fa-ruler me-2"></i>Unit: {{ $activity->unit }}
                        </p>
                    </div>
                </div>
                <div>
                    <span
                        class="badge bg-{{ $activity->status == 'completed'
                            ? 'success'
                            : ($activity->status == 'in_progress'
                                ? 'primary'
                                : ($activity->status == 'delayed'
                                    ? 'danger'
                                    : 'secondary')) }} p-3">
                        {{ strtoupper(str_replace('_', ' ', $activity->status)) }}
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
                    <i class="fas fa-bullseye"></i>
                </div>
                <div class="stat-value">{{ $stats->total_targets ?? 0 }}</div>
                <div class="stat-label">Total Target Harian</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-value">{{ $stats->total_reports ?? 0 }}</div>
                <div class="stat-label">Laporan Masuk</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value">{{ number_format($stats->total_planned ?? 0, 2) }}</div>
                <div class="stat-label">Total Target</div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-value">{{ $stats->open_constraints ?? 0 }}</div>
                <div class="stat-label">Kendala Aktif</div>
            </div>
        </div>
    </div>

    <!-- Progress Detail -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-pie me-2"></i>
                    Progress Overview
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block">
                            <canvas id="progressChart" width="200" height="200"></canvas>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <h3 class="mb-0">{{ number_format($activity->progress_percent, 1) }}%</h3>
                                <small class="text-muted">Progress</small>
                            </div>
                        </div>
                    </div>

                    <div class="row text-center">
                        <div class="col-6">
                            <div class="stat-value text-primary">{{ number_format($activity->planned_qty_total, 2) }}</div>
                            <small class="text-muted">Target Total</small>
                        </div>
                        <div class="col-6">
                            <div class="stat-value text-success">{{ number_format($activity->actual_qty_total, 2) }}</div>
                            <small class="text-muted">Aktual Total</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Timeline
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <td><i class="fas fa-calendar-plus text-primary me-2"></i>Target Mulai:</td>
                            <td class="fw-bold">
                                {{ $activity->planned_start_date ? date('d/m/Y', strtotime($activity->planned_start_date)) : '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-calendar-check text-success me-2"></i>Target Selesai:</td>
                            <td class="fw-bold">
                                {{ $activity->planned_end_date ? date('d/m/Y', strtotime($activity->planned_end_date)) : '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-clock text-warning me-2"></i>Sisa Hari:</td>
                            <td class="fw-bold">
                                @php
                                    $today = now();
                                    $endDate = $activity->planned_end_date
                                        ? \Carbon\Carbon::parse($activity->planned_end_date)
                                        : null;
                                    $daysLeft = $endDate ? $today->diffInDays($endDate, false) : null;
                                @endphp
                                @if ($daysLeft !== null)
                                    @if ($daysLeft > 0)
                                        <span class="text-success">{{ floor($daysLeft) }} hari</span>
                                    @elseif($daysLeft < 0)
                                        <span class="text-danger">Terlambat {{ abs(floor($daysLeft)) }} hari</span>
                                    @else
                                        <span class="text-warning">Hari ini</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- resources/views/activities/show.blade.php --}}
    {{-- Cari bagian Recent Targets --}}

    <!-- Recent Targets - SEMUA DATA -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-history me-2"></i>
                        Daftar Target Harian ({{ count($recentTargets) }})
                    </span>
                    <div>
                        <button class="btn btn-sm btn-light me-2" onclick="refreshTable()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                        <a href="{{ route('daily-targets.create', ['activity_id' => $activity->id]) }}"
                            class="btn btn-sm btn-light">
                            <i class="fas fa-plus-circle me-1"></i>Tambah Target
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if (count($recentTargets) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover datatable" id="targetsTable">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Foreman</th>
                                        <th>Tim</th>
                                        <th>Target</th>
                                        <th>Aktual</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                        <th>Laporan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentTargets as $target)
                                        <tr>
                                            <td>{{ date('d/m/Y', strtotime($target->target_date)) }}</td>
                                            <td>
                                                <strong>{{ $target->foreman_name }}</strong>
                                                @if ($target->notes)
                                                    <i class="fas fa-info-circle text-info ms-1" data-bs-toggle="tooltip"
                                                        title="{{ $target->notes }}"></i>
                                                @endif
                                            </td>
                                            <td>{{ $target->assigned_team ?? '-' }}</td>
                                            <td class="text-end">{{ number_format($target->planned_qty, 2) }}
                                                {{ $activity->unit }}</td>
                                            <td class="text-end">{{ number_format($target->actual_qty ?? 0, 2) }}
                                                {{ $activity->unit }}</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1" style="height: 8px;">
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
                                                    $color = $statusColors[$target->status] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-{{ $color }}">
                                                    {{ ucfirst(str_replace('_', ' ', $target->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if ($target->actual_id)
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check-circle me-1"></i>Sudah
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-clock me-1"></i>Belum
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('daily-targets.show', $target->id) }}"
                                                        class="btn btn-sm btn-primary" title="Lihat Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if (in_array(Auth::user()->role, ['admin', 'engineer', 'scheduler']))
                                                        <a href="{{ route('daily-targets.edit', $target->id) }}"
                                                            class="btn btn-sm btn-warning" title="Edit Target">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (!$target->actual_id && Auth::user()->role == 'foreman')
                                                        <a href="{{ route('daily-actuals.create-from-target', $target->id) }}"
                                                            class="btn btn-sm btn-success" title="Input Laporan">
                                                            <i class="fas fa-pen"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Info Tambahan -->
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="alert alert-info mb-0">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Total Target:</strong> {{ count($recentTargets) }}
                                    | <strong>Sudah Lapor:</strong>
                                    {{ count(array_filter($recentTargets, fn($t) => $t->actual_id)) }}
                                    | <strong>Belum Lapor:</strong>
                                    {{ count(array_filter($recentTargets, fn($t) => !$t->actual_id)) }}
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <a href="{{ route('daily-targets.index', ['activity_id' => $activity->id]) }}"
                                    class="btn btn-outline-primary">
                                    <i class="fas fa-external-link-alt me-2"></i>Lihat Semua di Halaman Target
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada target harian untuk aktivitas ini</p>
                            <a href="{{ route('daily-targets.create', ['activity_id' => $activity->id]) }}"
                                class="btn btn-primary">
                                <i class="fas fa-plus-circle me-2"></i>Buat Target Pertama
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <a href="{{ route('activities.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
            <a href="{{ route('activities.edit', $activity->id) }}" class="btn btn-warning">
                <i class="fas fa-edit me-2"></i>Edit Aktivitas
            </a>
            <a href="{{ route('daily-targets.create', ['activity_id' => $activity->id]) }}" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Tambah Target
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            // Progress Chart
            var ctx = document.getElementById('progressChart').getContext('2d');
            var progressChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Progress', 'Sisa'],
                    datasets: [{
                        data: [{{ $activity->progress_percent }},
                            {{ 100 - $activity->progress_percent }}
                        ],
                        backgroundColor: ['#43e97b', '#e2e8f0'],
                        borderWidth: 0
                    }]
                },
                options: {
                    cutout: '80%',
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: false
                        }
                    }
                }
            });

            // DataTables dengan konfigurasi untuk banyak data
            if ($('#targetsTable').length > 0) {
                $('#targetsTable').DataTable({
                    language: {
                        "emptyTable": "Tidak ada data target",
                        "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ target",
                        "infoEmpty": "Menampilkan 0 sampai 0 dari 0 target",
                        "infoFiltered": "(disaring dari _MAX_ target keseluruhan)",
                        "lengthMenu": "Tampilkan _MENU_ target",
                        "search": "Cari:",
                        "zeroRecords": "Tidak ditemukan target yang sesuai",
                        "paginate": {
                            "first": "Pertama",
                            "last": "Terakhir",
                            "next": "Selanjutnya",
                            "previous": "Sebelumnya"
                        }
                    },
                    pageLength: 25, // Tampilkan 25 data per halaman
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "Semua"]
                    ],
                    order: [
                        [0, 'desc']
                    ], // Urutkan berdasarkan tanggal terbaru
                    columnDefs: [{
                        type: 'date',
                        targets: 0
                    }]
                });
            }

            // Inisialisasi tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        });




        function refreshTable() {
            $('#targetsTable').DataTable().ajax.reload();
        }
    </script>
@endpush
