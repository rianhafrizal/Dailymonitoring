{{-- resources/views/constraints/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Kendala - TIMNESS')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="fw-bold">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Daftar Kendala - TIMNESS
                </h2>
                <a href="{{ route('constraints.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-sync-alt me-2"></i>Reset Filter
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-filter me-2"></i>
                    Filter
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('constraints.index') }}" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="open" {{ request('status', 'open') == 'open' ? 'selected' : '' }}>Open
                                </option>
                                <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In
                                    Progress</option>
                                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved
                                </option>
                                <option value="">Semua</option>
                            </select>
                        </div>

                        @if (in_array(Auth::user()->role, ['admin', 'engineer', 'scheduler']))
                            <div class="col-md-2">
                                <label class="form-label">Proyek</label>
                                <select name="project_id" class="form-select">
                                    <option value="">Semua Proyek</option>
                                    @foreach ($projects as $project)
                                        <option value="{{ $project->id }}"
                                            {{ request('project_id') == $project->id ? 'selected' : '' }}>
                                            {{ $project->code }} - {{ $project->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Severity</label>
                                <select name="severity" class="form-select">
                                    <option value="">Semua</option>
                                    <option value="low" {{ request('severity') == 'low' ? 'selected' : '' }}>Low</option>
                                    <option value="medium" {{ request('severity') == 'medium' ? 'selected' : '' }}>Medium
                                    </option>
                                    <option value="high" {{ request('severity') == 'high' ? 'selected' : '' }}>High
                                    </option>
                                    <option value="critical" {{ request('severity') == 'critical' ? 'selected' : '' }}>
                                        Critical</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Kategori</label>
                                <select name="category" class="form-select">
                                    <option value="">Semua</option>
                                    @foreach (App\Models\Constraint::CATEGORIES as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ request('category') == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- TIMNESS Summary Cards - PERBAIKAN DI SINI -->
    @if (isset($stats) && count($stats) > 0)
        <div class="row mb-4">
            @foreach (App\Models\Constraint::CATEGORIES as $key => $label)
                @php
                    // Ambil data statistik untuk kategori ini jika ada
                    $statData = $stats[$key] ?? ['active' => 0, 'total' => 0];

                    // Tentukan warna berdasarkan kategori (hardcoded)
                    $colors = [
                        'tools' => 'secondary',
                        'information' => 'info',
                        'material' => 'warning',
                        'manpower' => 'primary',
                        'equipment' => 'danger',
                        'safety' => 'success',
                        'space' => 'dark',
                        'other' => 'secondary',
                    ];
                    $color = $colors[$key] ?? 'secondary';

                    // Icon untuk setiap kategori
                    $icons = [
                        'tools' => 'fas fa-tools',
                        'information' => 'fas fa-file-alt',
                        'material' => 'fas fa-cubes',
                        'manpower' => 'fas fa-users',
                        'equipment' => 'fas fa-truck',
                        'safety' => 'fas fa-hard-hat',
                        'space' => 'fas fa-arrows-alt',
                        'other' => 'fas fa-question-circle',
                    ];
                    $icon = $icons[$key] ?? 'fas fa-exclamation-triangle';
                @endphp
                <div class="col-md-3 col-6 mb-3">
                    <div class="card h-100 border-{{ $color }}">
                        <div class="card-body text-center">
                            <i class="{{ $icon }} fa-2x text-{{ $color }} mb-2"></i>
                            <h6>{{ explode(' - ', $label)[0] }}</h6>
                            <h4>{{ $statData['active'] }}</h4>
                            <small class="text-muted">Active</small>
                            @if ($statData['total'] > 0)
                                <br>
                                <small class="text-muted">Total: {{ $statData['total'] }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Daftar Kendala -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>
                        <i class="fas fa-list me-2"></i>
                        Daftar Kendala ({{ count($constraints) }})
                    </span>
                    <span class="badge bg-light text-dark">
                        @if (request('status'))
                            Status: {{ ucfirst(request('status')) }}
                        @else
                            Semua Status
                        @endif
                    </span>
                </div>
                <div class="card-body">
                    @if (count($constraints) > 0)
                        <div class="table-responsive">
                            <table class="table datatable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal</th>
                                        <th>Proyek</th>
                                        <th>Aktivitas</th>
                                        <th>Kategori</th>
                                        <th>Deskripsi</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Foreman</th>
                                        <th>Hari</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($constraints as $constraint)
                                        <tr>
                                            <td>#{{ $constraint->id }}</td>
                                            <td>{{ date('d/m/Y', strtotime($constraint->target_date ?? $constraint->created_at)) }}
                                            </td>
                                            <td>{{ $constraint->project_code ?? '-' }}</td>
                                            <td>
                                                <strong>{{ $constraint->activity_code ?? '-' }}</strong><br>
                                                <small>{{ Str::limit($constraint->activity_name ?? '', 30) }}</small>
                                            </td>
                                            <td>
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
                                                @endphp
                                                <span class="badge bg-{{ $catColor }}">
                                                    {{ ucfirst($constraint->category) }}
                                                </span>
                                            </td>
                                            <td>{{ Str::limit($constraint->description, 50) }}</td>
                                            <td>
                                                @php
                                                    $sevColors = [
                                                        'critical' => 'danger',
                                                        'high' => 'warning',
                                                        'medium' => 'info',
                                                        'low' => 'secondary',
                                                    ];
                                                    $sevColor = $sevColors[$constraint->severity] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-{{ $sevColor }}">
                                                    {{ ucfirst($constraint->severity) }}
                                                </span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'open' => 'warning',
                                                        'in_progress' => 'primary',
                                                        'resolved' => 'success',
                                                    ];
                                                    $statusColor = $statusColors[$constraint->status] ?? 'secondary';
                                                    $statusLabels = [
                                                        'open' => 'Open',
                                                        'in_progress' => 'In Progress',
                                                        'resolved' => 'Resolved',
                                                    ];
                                                    $statusLabel =
                                                        $statusLabels[$constraint->status] ??
                                                        ucfirst($constraint->status);
                                                @endphp
                                                <span class="badge bg-{{ $statusColor }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </td>
                                            <td>{{ $constraint->foreman_name ?? '-' }}</td>
                                            <td>
                                                @if ($constraint->status != 'resolved')
                                                    {{ $constraint->days_open ?? $constraint->created_at ? now()->diffInDays($constraint->created_at) : '-' }}
                                                    hari
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('constraints.show', $constraint->id) }}"
                                                    class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if (in_array(Auth::user()->role, ['admin', 'engineer']))
                                                    @if ($constraint->status != 'resolved')
                                                        <a href="{{ route('constraints.resolve', $constraint->id) }}"
                                                            class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                            <h5>Tidak Ada Kendala</h5>
                            <p class="text-muted">Semua kendala telah diselesaikan atau belum ada laporan kendala.</p>
                            @if (in_array(Auth::user()->role, ['admin', 'engineer', 'scheduler']))
                                <a href="{{ route('constraints.index') }}" class="btn btn-primary mt-2">
                                    <i class="fas fa-sync-alt me-2"></i>Reset Filter
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            if ($('.datatable').length > 0) {
                $('.datatable').DataTable({
                    language: {
                        "emptyTable": "Tidak ada data",
                        "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                        "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
                        "infoFiltered": "(disaring dari _MAX_ entri keseluruhan)",
                        "lengthMenu": "Tampilkan _MENU_ entri",
                        "search": "Cari:",
                        "zeroRecords": "Tidak ada data yang sesuai",
                        "paginate": {
                            "first": "Pertama",
                            "last": "Terakhir",
                            "next": "Selanjutnya",
                            "previous": "Sebelumnya"
                        }
                    },
                    pageLength: 25,
                    order: [
                        [1, 'desc']
                    ]
                });
            }
        });
    </script>
@endpush
