{{-- resources/views/constraints/resolve.blade.php --}}
@extends('layouts.app')

@section('title', 'Selesaikan Kendala')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon success me-3">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Selesaikan Kendala</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        #{{ $constraint->id }} - {{ $constraint->category }}: {{ Str::limit($constraint->description, 50) }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-check-circle me-2"></i>
                    Form Penyelesaian Kendala
                </div>
                <div class="card-body">
                    <!-- Informasi Kendala -->
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted">Kategori</small>
                                <h6>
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
                                    <span class="badge bg-{{ $catColor }}">{{ ucfirst($constraint->category) }}</span>
                                </h6>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Severity</small>
                                <h6>
                                    @php
                                        $sevColors = [
                                            'critical' => 'danger',
                                            'high' => 'warning',
                                            'medium' => 'info',
                                            'low' => 'secondary',
                                        ];
                                        $sevColor = $sevColors[$constraint->severity] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $sevColor }}">{{ ucfirst($constraint->severity) }}</span>
                                </h6>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Status</small>
                                <h6>
                                    <span class="badge bg-warning">Open</span>
                                    <i class="fas fa-arrow-right mx-2"></i>
                                    <span class="badge bg-success">Resolved</span>
                                </h6>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <small class="text-muted">Deskripsi Kendala</small>
                                <p class="mb-0">{{ $constraint->description }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Target Terkait -->
                    @if (isset($constraint->target_date))
                        <div class="card bg-light mb-4">
                            <div class="card-header bg-secondary text-white">
                                <i class="fas fa-bullseye me-2"></i>
                                Target Terkait
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">Proyek</small>
                                        <p class="fw-bold">{{ $constraint->project_name ?? '-' }}
                                            ({{ $constraint->project_code ?? '-' }})</p>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">Aktivitas</small>
                                        <p class="fw-bold">{{ $constraint->activity_code ?? '-' }} -
                                            {{ $constraint->activity_name ?? '-' }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">Tanggal Target</small>
                                        <p class="fw-bold">{{ date('d/m/Y', strtotime($constraint->target_date)) }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">Foreman</small>
                                        <p class="fw-bold">{{ $constraint->foreman_name ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Form Resolusi -->
                    <form action="{{ route('constraints.mark-resolved', $constraint->id) }}" method="POST">
                        @csrf
                        @method('POST')

                        <div class="mb-3">
                            <label class="form-label">Solusi / Tindakan yang Dilakukan <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control @error('resolution') is-invalid @enderror" name="resolution" rows="5"
                                placeholder="Jelaskan tindakan yang telah dilakukan untuk menyelesaikan kendala ini...">{{ old('resolution') }}</textarea>
                            @error('resolution')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Minimal 5 karakter. Jelaskan langkah-langkah yang diambil untuk
                                mengatasi kendala.</small>
                        </div>

                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Perhatian:</strong> Setelah kendala diselesaikan, status akan berubah menjadi "Resolved"
                            dan tidak dapat diubah kembali menjadi Open.
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('constraints.show', $constraint->id) }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check-circle me-2"></i>Selesaikan Kendala
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
