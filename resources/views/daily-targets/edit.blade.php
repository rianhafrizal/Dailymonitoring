{{-- resources/views/daily-actuals/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Input Laporan Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon success me-3">
                    <i class="fas fa-pen-alt"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Input Laporan Harian</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-clipboard-check me-2"></i>
                        {{ $target->project_name }} - {{ $target->activity_code }}: {{ $target->activity_name }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-edit me-2"></i>
                    Form Laporan Harian
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <small>Tanggal Target</small>
                                <h6>{{ date('d/m/Y', strtotime($target->target_date)) }}</h6>
                            </div>
                            <div class="col-md-4">
                                <small>Target</small>
                                <h6>{{ number_format($target->planned_qty, 2) }} {{ $target->unit }}</h6>
                            </div>
                            <div class="col-md-4">
                                <small>Tim</small>
                                <h6>{{ $target->assigned_team ?? '-' }}</h6>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('daily-actuals.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="daily_target_id" value="{{ $target->id }}">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Jumlah Aktual <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01"
                                        class="form-control @error('actual_qty') is-invalid @enderror" name="actual_qty"
                                        id="actual_qty" value="{{ old('actual_qty') }}" placeholder="0.00" required>
                                    <span class="input-group-text">{{ $target->unit }}</span>
                                </div>
                                @error('actual_qty')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Progress (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('progress_percent') is-invalid @enderror"
                                    name="progress_percent" id="progress_percent" value="{{ old('progress_percent') }}"
                                    placeholder="0.00" min="0" max="100" required>
                                @error('progress_percent')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Jumlah Tenaga Kerja</label>
                                <input type="number" class="form-control @error('manpower') is-invalid @enderror"
                                    name="manpower" value="{{ old('manpower', 0) }}" min="0">
                                @error('manpower')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Jumlah Alat</label>
                                <input type="number" class="form-control @error('equipment') is-invalid @enderror"
                                    name="equipment" value="{{ old('equipment', 0) }}" min="0">
                                @error('equipment')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Jam Kerja</label>
                                <input type="number" step="0.5"
                                    class="form-control @error('working_hours') is-invalid @enderror" name="working_hours"
                                    value="{{ old('working_hours', 8) }}" min="0" max="24">
                                @error('working_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan / Keterangan</label>
                            <textarea class="form-control @error('remarks') is-invalid @enderror" name="remarks" rows="3"
                                placeholder="Catatan tambahan (opsional)">{{ old('remarks') }}</textarea>
                            @error('remarks')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-warning">
                            <i class="fas fa-calculator me-2"></i>
                            <strong>Kalkulator Progress:</strong> Progress akan otomatis terisi berdasarkan rumus (Aktual /
                            Target) * 100
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Simpan Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Auto-calculate progress based on actual_qty
            $('#actual_qty').on('input', function() {
                var target = {{ $target->planned_qty }};
                var actual = $(this).val() || 0;
                var progress = (actual / target) * 100;

                if (progress > 100) progress = 100;
                if (progress < 0) progress = 0;

                $('#progress_percent').val(progress.toFixed(2));
            });
        });
    </script>
@endpush
