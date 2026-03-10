{{-- resources/views/dashboard/scheduler.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard Scheduler')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Dashboard Scheduler</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-chart-line me-2"></i>
                            Manajemen Jadwal dan Analisis LPS
                        </p>
                    </div>
                </div>
                <div>
                    <a href="{{ route('lps.weekly-workplan') }}" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>Buat Rencana Mingguan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-project-diagram"></i>
                </div>
                <div class="stat-value">{{ count($projects) }}</div>
                <div class="stat-label">Proyek Aktif</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-value">{{ $productivityMetrics->total_targets_month ?? 0 }}</div>
                <div class="stat-label">Target Bulan Ini</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-value">{{ $productivityMetrics->missed_targets ?? 0 }}</div>
                <div class="stat-label">Target Terlewat</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon info">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value">{{ number_format($productivityMetrics->avg_achievement ?? 0, 1) }}%</div>
                <div class="stat-label">Rata-rata Pencapaian</div>
            </div>
        </div>
    </div>

    <!-- PPC Trends Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-line me-2"></i>
                    Tren PPC (Percent Plan Complete) - 12 Minggu Terakhir
                </div>
                <div class="card-body">
                    <canvas id="ppcChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Weekly Plans -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-calendar-week me-2"></i>
                        Weekly Work Plan (LPS) - 4 Minggu Terakhir
                    </span>
                    <a href="{{ route('lps.weekly-workplan') }}" class="btn btn-sm btn-light">
                        <i class="fas fa-plus-circle me-1"></i>Buat Baru
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table datatable">
                            <thead>
                                <tr>
                                    <th>Proyek</th>
                                    <th>Minggu</th>
                                    <th>Periode</th>
                                    <th>Planned PPC</th>
                                    <th>Actual PPC</th>
                                    <th>Varians</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($weeklyPlans as $plan)
                                    @php
                                        $variance = $plan->actual_ppc - $plan->planned_ppc;
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $plan->project_code }}</strong><br>
                                            <small>{{ $plan->project_name }}</small>
                                        </td>
                                        <td>Minggu {{ $plan->week_number }}</td>
                                        <td>{{ date('d/m', strtotime($plan->week_start_date)) }} -
                                            {{ date('d/m', strtotime($plan->week_end_date)) }}</td>
                                        <td class="text-end">{{ number_format($plan->planned_ppc, 2) }}%</td>
                                        <td class="text-end">{{ number_format($plan->actual_ppc, 2) }}%</td>
                                        <td>
                                            <span class="badge bg-{{ $variance >= 0 ? 'success' : 'danger' }}">
                                                {{ $variance >= 0 ? '+' : '' }}{{ number_format($variance, 2) }}%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $plan->status_color }}">
                                                {{ $plan->status_color == 'success' ? 'On Track' : ($plan->status_color == 'warning' ? 'Need Attention' : 'Critical') }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('lps.weekly-workplan', ['project_id' => $plan->project_id, 'week_start' => $plan->week_start_date]) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <p class="text-muted mb-0">Belum ada rencana mingguan</p>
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

    <!-- Upcoming Targets -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Target Mendatang (14 Hari ke Depan)
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Proyek</th>
                                    <th>Aktivitas</th>
                                    <th>Foreman</th>
                                    <th>Target</th>
                                    <th>Laporan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($upcomingTargets as $target)
                                    <tr
                                        class="{{ $target->date_status == 'overdue' ? 'table-danger' : ($target->date_status == 'today' ? 'table-warning' : '') }}">
                                        <td>
                                            @if ($target->date_status == 'overdue')
                                                <span class="badge bg-danger">Terlambat {{ abs($target->days_left) }}
                                                    hari</span>
                                            @elseif($target->date_status == 'today')
                                                <span class="badge bg-warning">Hari Ini</span>
                                            @else
                                                <span class="badge bg-success">{{ $target->days_left }} hari lagi</span>
                                            @endif
                                        </td>
                                        <td>{{ date('d/m/Y', strtotime($target->target_date)) }}</td>
                                        <td>
                                            <strong>{{ $target->project_code }}</strong><br>
                                            <small>{{ $target->project_name }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $target->activity_code }}</strong><br>
                                            <small>{{ $target->activity_name }}</small>
                                        </td>
                                        <td>{{ $target->foreman_name }}</td>
                                        <td class="text-end">{{ number_format($target->planned_qty, 2) }}
                                            {{ $target->unit }}</td>
                                        <td>
                                            @if ($target->has_report)
                                                <span class="badge bg-success">Sudah</span>
                                            @else
                                                <span class="badge bg-warning">Belum</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('daily-targets.show', $target->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <p class="text-muted mb-0">Tidak ada target dalam 14 hari ke depan</p>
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

    <!-- Constraint Analysis -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Analisis Kendala (3 Bulan Terakhir)
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>Severity</th>
                                    <th>Total</th>
                                    <th>Proyek Terdampak</th>
                                    <th>Aktivitas</th>
                                    <th>Masih Aktif</th>
                                    <th>Rata-rata Resolusi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($constraintAnalysis as $constraint)
                                    <tr>
                                        <td>
                                            <span
                                                class="badge bg-{{ $constraint->category == 'material'
                                                    ? 'secondary'
                                                    : ($constraint->category == 'manpower'
                                                        ? 'primary'
                                                        : ($constraint->category == 'equipment'
                                                            ? 'info'
                                                            : ($constraint->category == 'weather'
                                                                ? 'warning'
                                                                : 'dark'))) }}">
                                                {{ ucfirst($constraint->category) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span
                                                class="badge bg-{{ $constraint->severity == 'critical'
                                                    ? 'danger'
                                                    : ($constraint->severity == 'high'
                                                        ? 'warning'
                                                        : ($constraint->severity == 'medium'
                                                            ? 'info'
                                                            : 'secondary')) }}">
                                                {{ ucfirst($constraint->severity) }}
                                            </span>
                                        </td>
                                        <td class="fw-bold">{{ $constraint->total }}</td>
                                        <td>{{ $constraint->affected_projects }}</td>
                                        <td>{{ $constraint->affected_activities }}</td>
                                        <td>
                                            @if ($constraint->open_count > 0)
                                                <span class="badge bg-danger">{{ $constraint->open_count }} aktif</span>
                                            @else
                                                <span class="badge bg-success">0</span>
                                            @endif
                                        </td>
                                        <td>{{ $constraint->avg_resolution_days ? number_format($constraint->avg_resolution_days, 1) . ' hari' : '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <p class="text-muted mb-0">Tidak ada data kendala</p>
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

    <!-- Productivity Metrics -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-3x text-primary mb-3"></i>
                    <h5>Produktivitas Tenaga Kerja</h5>
                    <h2 class="fw-bold">{{ number_format($productivityMetrics->productivity_rate ?? 0, 2) }}</h2>
                    <p class="text-muted">unit / orang-jam</p>
                    <small class="text-success">
                        <i class="fas fa-arrow-up me-1"></i>Rata-rata
                        {{ number_format($productivityMetrics->avg_manpower ?? 0, 1) }} orang
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                    <h5>Jam Kerja Rata-rata</h5>
                    <h2 class="fw-bold">{{ number_format($productivityMetrics->avg_working_hours ?? 0, 1) }}</h2>
                    <p class="text-muted">jam / hari</p>
                    <small class="text-info">
                        <i class="fas fa-chart-line me-1"></i>Dari {{ $productivityMetrics->total_reports_month ?? 0 }}
                        laporan
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h5>Target Completion</h5>
                    <h2 class="fw-bold">{{ number_format($productivityMetrics->avg_achievement ?? 0, 1) }}%</h2>
                    <p class="text-muted">dari target</p>
                    <small class="text-{{ ($productivityMetrics->missed_targets ?? 0) > 0 ? 'danger' : 'success' }}">
                        <i class="fas fa-exclamation-circle me-1"></i>{{ $productivityMetrics->missed_targets ?? 0 }}
                        target terlewat
                    </small>
                </div>
            </div>
        </div>
    </div>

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
                        <div class="col-md-3">
                            <a href="{{ route('lps.weekly-workplan') }}" class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-calendar-plus fa-2x mb-2"></i>
                                <div>Buat Weekly Plan</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="#" onclick="calculatePPC()" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-calculator fa-2x mb-2"></i>
                                <div>Hitung PPC</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="#" onclick="exportSchedule()" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-file-export fa-2x mb-2"></i>
                                <div>Export Jadwal</div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="#" onclick="viewAnalysis()" class="btn btn-outline-info w-100 py-3">
                                <i class="fas fa-chart-pie fa-2x mb-2"></i>
                                <div>Analisis LPS</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            // PPC Trends Chart
            var ctx = document.getElementById('ppcChart').getContext('2d');
            var ppcData = @json($ppcTrends);

            var ppcChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ppcData.map(item => item.week_label),
                    datasets: [{
                        label: 'Planned PPC',
                        data: ppcData.map(item => item.avg_planned),
                        borderColor: '#4299e1',
                        backgroundColor: 'rgba(66, 153, 225, 0.1)',
                        tension: 0.4,
                        fill: false
                    }, {
                        label: 'Actual PPC',
                        data: ppcData.map(item => item.avg_actual),
                        borderColor: '#48bb78',
                        backgroundColor: 'rgba(72, 187, 120, 0.1)',
                        tension: 0.4,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.raw.toFixed(2) + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    }
                }
            });

            // DataTables
            $('.datatable').DataTable({
                language: {
                    url: '/assets/datatables/lang/id.json'
                },
                pageLength: 10,
                order: [
                    [1, 'desc']
                ]
            });
        });

        function calculatePPC() {
            Swal.fire({
                title: 'Hitung PPC',
                html: `
            <select id="project_id" class="form-select mb-3">
                <option value="">Pilih Proyek</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->code }} - {{ $project->name }}</option>
                @endforeach
            </select>
            <input type="week" id="week" class="form-control" value="{{ date('Y-\WW') }}">
        `,
                showCancelButton: true,
                confirmButtonText: 'Hitung',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const projectId = $('#project_id').val();
                    const week = $('#week').val();

                    if (!projectId) {
                        Swal.showValidationMessage('Pilih proyek terlebih dahulu');
                        return false;
                    }

                    return {
                        projectId,
                        week
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Proses hitung PPC
                    window.location.href =
                        `{{ route('lps.weekly-workplan') }}?project_id=${result.value.projectId}&week=${result.value.week}`;
                }
            });
        }

        function exportSchedule() {
            Swal.fire({
                title: 'Export Jadwal',
                html: `
            <select id="project_id" class="form-select mb-3">
                <option value="">Pilih Proyek</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->code }} - {{ $project->name }}</option>
                @endforeach
            </select>
            <input type="week" id="week" class="form-control" value="{{ date('Y-\WW') }}">
        `,
                showCancelButton: true,
                confirmButtonText: 'Export',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    showAlert('info', 'Fitur export sedang dalam pengembangan');
                }
            });
        }

        function viewAnalysis() {
            Swal.fire({
                title: 'Pilih Proyek',
                input: 'select',
                inputOptions: {
                    @foreach ($projects as $project)
                        '{{ $project->id }}': '{{ $project->code }} - {{ $project->name }}',
                    @endforeach
                },
                showCancelButton: true,
                confirmButtonText: 'Lihat Analisis',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `/lps/analysis/${result.value}`;
                }
            });
        }
    </script>
@endpush
