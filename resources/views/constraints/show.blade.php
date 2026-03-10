{{-- resources/views/constraints/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Kendala')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex align-items-center">
                    <div class="stat-icon warning me-3">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Detail Kendala #{{ $constraint->id }}</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            {{ date('d/m/Y H:i', strtotime($constraint->created_at)) }}
                            <span class="mx-2">|</span>
                            <i class="fas fa-user me-2"></i>
                            {{ $constraint->foreman_name ?? 'Unknown' }}
                        </p>
                    </div>
                </div>
                <div>
                    @php
                        $statusColors = [
                            'open' => 'warning',
                            'in_progress' => 'primary',
                            'resolved' => 'success',
                        ];
                        $statusColor = $statusColors[$constraint->status] ?? 'secondary';
                        $statusLabels = [
                            'open' => 'OPEN',
                            'in_progress' => 'IN PROGRESS',
                            'resolved' => 'RESOLVED',
                        ];
                        $statusLabel = $statusLabels[$constraint->status] ?? strtoupper($constraint->status);
                    @endphp
                    <span class="badge bg-{{ $statusColor }} p-3">
                        <i class="fas fa-circle me-2"></i>
                        {{ $statusLabel }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informasi Kendala -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-warning text-white">
                    <i class="fas fa-info-circle me-2"></i>
                    Informasi Kendala
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td width="35%">Kategori:</td>
                            <td class="fw-bold">
                                @php
                                    $catColors = [
                                        'tools' => 'secondary',
                                        'information' => 'info',
                                        'material' => 'warning',
                                        'manpower' => 'primary',
                                        'equipment' => 'danger',
                                        'safety' => 'success',
                                        'space' => 'dark',
                                        'other' => 'secondary',
                                    ];
                                    $catColor = $catColors[$constraint->category] ?? 'secondary';
                                    $catLabels = [
                                        'tools' => 'Tools - Peralatan',
                                        'information' => 'Information - Informasi',
                                        'material' => 'Material - Bahan',
                                        'manpower' => 'Manpower - Tenaga Kerja',
                                        'equipment' => 'Equipment - Alat Berat',
                                        'safety' => 'Safety - Keselamatan',
                                        'space' => 'Space - Ruang Kerja',
                                        'other' => 'Lainnya',
                                    ];
                                    $catLabel = $catLabels[$constraint->category] ?? ucfirst($constraint->category);
                                @endphp
                                <span class="badge bg-{{ $catColor }} p-2">{{ $catLabel }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>Severity:</td>
                            <td class="fw-bold">
                                @php
                                    $sevColors = [
                                        'critical' => 'danger',
                                        'high' => 'warning',
                                        'medium' => 'info',
                                        'low' => 'secondary',
                                    ];
                                    $sevColor = $sevColors[$constraint->severity] ?? 'secondary';
                                    $sevLabels = [
                                        'critical' => 'Critical - Kritis',
                                        'high' => 'High - Tinggi',
                                        'medium' => 'Medium - Sedang',
                                        'low' => 'Low - Ringan',
                                    ];
                                    $sevLabel = $sevLabels[$constraint->severity] ?? ucfirst($constraint->severity);
                                @endphp
                                <span class="badge bg-{{ $sevColor }} p-2">{{ $sevLabel }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td>Deskripsi:</td>
                            <td class="fw-bold">{{ $constraint->description }}</td>
                        </tr>
                        <tr>
                            <td>Dilaporkan oleh:</td>
                            <td class="fw-bold">{{ $constraint->foreman_name ?? 'Unknown' }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal Lapor:</td>
                            <td>{{ date('d/m/Y H:i:s', strtotime($constraint->created_at)) }}</td>
                        </tr>
                        <tr>
                            <td>Terakhir Update:</td>
                            <td>{{ date('d/m/Y H:i:s', strtotime($constraint->updated_at)) }}</td>
                        </tr>
                        <tr>
                            <td>Hari Terbuka:</td>
                            <td>
                                @php
                                    $daysOpen = $constraint->resolved_at
                                        ? round(
                                            (strtotime($constraint->resolved_at) - strtotime($constraint->created_at)) /
                                                86400,
                                            1,
                                        )
                                        : round((time() - strtotime($constraint->created_at)) / 86400, 1);
                                @endphp
                                <span class="fw-bold">{{ $daysOpen }} hari</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Informasi Target Terkait -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-bullseye me-2"></i>
                    Target Terkait
                </div>
                <div class="card-body">
                    @if (isset($constraint->target_date))
                        <table class="table table-borderless">
                            <tr>
                                <td width="40%">Proyek:</td>
                                <td class="fw-bold">{{ $constraint->project_name ?? '-' }}
                                    ({{ $constraint->project_code ?? '-' }})</td>
                            </tr>
                            <tr>
                                <td>Aktivitas:</td>
                                <td class="fw-bold">{{ $constraint->activity_code ?? '-' }} -
                                    {{ $constraint->activity_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Tanggal Target:</td>
                                <td>{{ date('d/m/Y', strtotime($constraint->target_date)) }}</td>
                            </tr>
                            <tr>
                                <td>Target Quantity:</td>
                                <td class="fw-bold">{{ number_format($constraint->planned_qty ?? 0, 2) }}
                                    {{ $constraint->unit ?? '' }}</td>
                            </tr>
                            <tr>
                                <td>Foreman:</td>
                                <td>{{ $constraint->foreman_name ?? '-' }}</td>
                            </tr>
                        </table>

                        <div class="mt-3">
                            <a href="{{ route('daily-targets.show', $constraint->daily_target_id) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-2"></i>Lihat Detail Target
                            </a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-circle fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Informasi target tidak tersedia</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Jika sudah resolved, tampilkan informasi resolusi -->
    @if ($constraint->status == 'resolved')
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-check-circle me-2"></i>
                        Resolusi Kendala
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <p class="mb-2"><strong>Resolusi:</strong></p>
                                <p class="bg-light p-3 rounded">{{ $constraint->resolution ?? 'Tidak ada resolusi' }}</p>
                            </div>
                            <div class="col-md-4">
                                <table class="table table-borderless">
                                    <tr>
                                        <td>Diselesaikan oleh:</td>
                                        <td class="fw-bold">{{ $constraint->resolved_by_name ?? 'System' }}</td>
                                    </tr>
                                    <tr>
                                        <td>Tanggal selesai:</td>
                                        <td>{{ $constraint->resolved_at ? date('d/m/Y H:i:s', strtotime($constraint->resolved_at)) : '-' }}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="d-flex justify-content-between">
                <div>
                    <a href="{{ route('constraints.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar
                    </a>
                    <a href="{{ route('daily-targets.show', $constraint->daily_target_id) }}" class="btn btn-info">
                        <i class="fas fa-eye me-2"></i>Lihat Target
                    </a>
                </div>
                <div>
                    @if (in_array(Auth::user()->role, ['admin', 'engineer']))
                        @if ($constraint->status != 'resolved')
                            <a href="{{ route('constraints.resolve', $constraint->id) }}" class="btn btn-success me-2">
                                <i class="fas fa-check-circle me-2"></i>Selesaikan Kendala
                            </a>
                        @endif
                        <button type="button" class="btn btn-danger"
                            onclick="confirmDelete('{{ route('constraints.destroy', $constraint->id) }}', 'Kendala ini akan dihapus permanen!')">
                            <i class="fas fa-trash me-2"></i>Hapus Kendala
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .table-borderless td {
            border: none;
            padding: 0.5rem 0;
        }
    </style>
@endpush

@push('scripts')
    <script>
        function confirmDelete(url, message) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire(
                                'Terhapus!',
                                'Kendala berhasil dihapus.',
                                'success'
                            ).then(() => {
                                window.location.href = '{{ route('constraints.index') }}';
                            });
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Error!',
                                'Gagal menghapus kendala',
                                'error'
                            );
                        }
                    });
                }
            });
        }
    </script>
@endpush
