{{-- resources/views/daily-targets/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Target Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Detail Target Harian</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            {{ date('d/m/Y', strtotime($target->target_date)) }}
                            <span class="mx-2">|</span>
                            <i class="fas fa-project-diagram me-2"></i>
                            {{ $target->project_name }} ({{ $target->project_code }})
                        </p>
                    </div>
                </div>
                <div>
                    <span
                        class="badge bg-{{ $target->status == 'completed'
                            ? 'success'
                            : ($target->status == 'in_progress'
                                ? 'primary'
                                : ($target->status == 'delayed'
                                    ? 'danger'
                                    : 'secondary')) }} p-3">
                        {{ strtoupper(str_replace('_', ' ', $target->status)) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informasi Target -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-bullseye me-2"></i>
                    Informasi Target
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td width="40%"><i class="fas fa-tasks text-primary me-2"></i>Aktivitas:</td>
                            <td class="fw-bold">{{ $target->activity_code }} - {{ $target->activity_name }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-user-tie text-success me-2"></i>Foreman:</td>
                            <td class="fw-bold">{{ $target->foreman_name }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-phone text-info me-2"></i>Kontak Foreman:</td>
                            <td>{{ $target->foreman_phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-users text-warning me-2"></i>Tim:</td>
                            <td>{{ $target->assigned_team ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-calendar text-danger me-2"></i>Tanggal Target:</td>
                            <td>{{ date('d/m/Y', strtotime($target->target_date)) }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-ruler text-secondary me-2"></i>Unit:</td>
                            <td>{{ $target->unit }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Informasi Laporan (Jika Ada) -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-{{ $target->actual_id ? 'success' : 'warning' }} text-white">
                    <i class="fas fa-clipboard-check me-2"></i>
                    {{ $target->actual_id ? 'Laporan Sudah Ada' : 'Belum Ada Laporan' }}
                </div>
                <div class="card-body">
                    @if ($target->actual_id)
                        <table class="table table-borderless">
                            <tr>
                                <td width="40%"><i class="fas fa-chart-line text-primary me-2"></i>Aktual:</td>
                                <td class="fw-bold">{{ number_format($target->actual_qty, 2) }} {{ $target->unit }}</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-percent text-success me-2"></i>Progress:</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1" style="height: 10px;">
                                            <div class="progress-bar bg-success"
                                                style="width: {{ $target->actual_progress }}%"></div>
                                        </div>
                                        <span class="ms-2 fw-bold">{{ number_format($target->actual_progress, 2) }}%</span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-users text-info me-2"></i>Tenaga Kerja:</td>
                                <td>{{ $target->manpower }} orang</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-tools text-warning me-2"></i>Alat:</td>
                                <td>{{ $target->equipment }} unit</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-clock text-danger me-2"></i>Jam Kerja:</td>
                                <td>{{ $target->working_hours }} jam</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-calendar-alt text-secondary me-2"></i>Dilaporkan:</td>
                                <td>{{ date('d/m/Y H:i', strtotime($target->report_date)) }}</td>
                            </tr>
                        </table>

                        @if ($target->actual_remarks)
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-comment me-2"></i>
                                <strong>Catatan:</strong> {{ $target->actual_remarks }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-clock fa-4x text-muted mb-3"></i>
                            <h5>Belum ada laporan untuk target ini</h5>
                            <p class="text-muted">Foreman belum menginput laporan harian</p>
                            @if (Auth::user()->role == 'foreman' && Auth::id() == $target->foreman_id)
                                <a href="{{ route('daily-actuals.create-from-target', $target->id) }}"
                                    class="btn btn-primary mt-2">
                                    <i class="fas fa-pen me-2"></i>Input Laporan Sekarang
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Perbandingan Target vs Aktual -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-bar me-2"></i>
                    Perbandingan Target vs Aktual
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <canvas id="comparisonChart" height="100"></canvas>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <h3 class="mb-3">Pencapaian</h3>
                                @php
                                    $achievement =
                                        $target->planned_qty > 0
                                            ? ($target->actual_qty / $target->planned_qty) * 100
                                            : 0;
                                @endphp
                                <div
                                    class="display-1 fw-bold text-{{ $achievement >= 100 ? 'success' : ($achievement >= 80 ? 'warning' : 'danger') }}">
                                    {{ number_format($achievement, 1) }}%
                                </div>
                                <p class="text-muted mt-2">
                                    dari target {{ number_format($target->planned_qty, 2) }} {{ $target->unit }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Constraints / Kendala -->
    @if (count($constraints) > 0)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Kendala yang Dilaporkan
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th>Deskripsi</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Resolusi</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($constraints as $constraint)
                                        <tr>
                                            <td>
                                                <span
                                                    class="badge bg-{{ $constraint->category == 'critical' ? 'danger' : 'warning' }}">
                                                    {{ ucfirst($constraint->category) }}
                                                </span>
                                            </td>
                                            <td>{{ $constraint->description }}</td>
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
                                            <td>
                                                <span
                                                    class="badge bg-{{ $constraint->status == 'resolved'
                                                        ? 'success'
                                                        : ($constraint->status == 'in_progress'
                                                            ? 'primary'
                                                            : 'warning') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $constraint->status)) }}
                                                </span>
                                            </td>
                                            <td>{{ $constraint->resolution ?? '-' }}</td>
                                            <td>{{ date('d/m/Y', strtotime($constraint->created_at)) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Tombol Aksi -->
    {{-- Sesudah (BENAR) --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="d-flex justify-content-between">
                <div>
                    <a href="{{ route('daily-targets.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
                <div>
                    @php
                        $canEdit = in_array(Auth::user()->role, ['admin', 'engineer', 'scheduler']);
                    @endphp

                    {{-- Tombol Edit Target (hanya untuk admin/engineer/scheduler) --}}
                    @if ($canEdit)
                        <a href="{{ route('daily-targets.edit', $target->id) }}" class="btn btn-warning me-2">
                            <i class="fas fa-edit me-2"></i>Edit Target
                        </a>
                    @endif

                    {{-- Tombol Buat/Edit Laporan (untuk foreman) --}}
                    @if (Auth::user()->role == 'foreman' && Auth::id() == $target->foreman_id)
                        @if (!$target->has_report)
                            <a href="{{ route('daily-actuals.create-from-target', $target->id) }}"
                                class="btn btn-success me-2">
                                <i class="fas fa-pen me-2"></i>Buat Laporan
                            </a>
                        @else
                            <a href="{{ route('daily-actuals.edit', $target->actual_id) }}" class="btn btn-info me-2">
                                <i class="fas fa-edit me-2"></i>Edit Laporan
                            </a>
                        @endif
                    @endif

                    {{-- Tombol Lihat Laporan (untuk semua role) --}}
                    @if ($target->has_report)
                        <a href="{{ route('daily-actuals.show', $target->actual_id) }}" class="btn btn-info me-2">
                            <i class="fas fa-eye me-2"></i>Lihat Laporan
                        </a>
                    @endif

                    {{-- Tombol Laporkan Kendala (untuk foreman) --}}
                    @if (Auth::user()->role == 'foreman' && Auth::id() == $target->foreman_id)
                        <a href="{{ route('constraints.create-from-target', $target->id) }}" class="btn btn-warning">
                            <i class="fas fa-exclamation-circle me-2"></i>Laporkan Kendala
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            // Comparison Chart
            var ctx = document.getElementById('comparisonChart').getContext('2d');
            var comparisonChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Target', 'Aktual'],
                    datasets: [{
                        label: 'Jumlah ({{ $target->unit }})',
                        data: [{{ $target->planned_qty }}, {{ $target->actual_qty ?? 0 }}],
                        backgroundColor: ['#4299e1', '#48bb78'],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        }
                    }
                }
            });
        });
    </script>
@endpush
