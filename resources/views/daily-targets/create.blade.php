{{-- resources/views/daily-targets/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah Target Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon success me-3">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Tambah Target Harian</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-calendar-plus me-2"></i>
                        Buat target baru untuk aktivitas proyek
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
                    Form Tambah Target Harian
                </div>
                <div class="card-body">
                    <form action="{{ route('daily-targets.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Pilih Aktivitas <span class="text-danger">*</span></label>
                            <select class="form-select @error('activity_id') is-invalid @enderror" name="activity_id"
                                id="activity_id" required>
                                <option value="">-- Pilih Aktivitas --</option>
                                @foreach ($activities as $activity)
                                    <option value="{{ $activity->id }}" data-project="{{ $activity->project_name }}"
                                        data-unit="{{ $activity->unit }}"
                                        {{ old('activity_id', request('activity_id')) == $activity->id ? 'selected' : '' }}>
                                        [{{ $activity->project_name }}] {{ $activity->code }} - {{ $activity->name }}
                                        ({{ $activity->unit }})
                                    </option>
                                @endforeach
                            </select>
                            @error('activity_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Pilih Foreman <span class="text-danger">*</span></label>
                                <select class="form-select @error('foreman_id') is-invalid @enderror" name="foreman_id"
                                    required>
                                    <option value="">-- Pilih Foreman --</option>
                                    @foreach ($foremen as $foreman)
                                        <option value="{{ $foreman->id }}"
                                            {{ old('foreman_id') == $foreman->id ? 'selected' : '' }}>
                                            {{ $foreman->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('foreman_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Tanggal Target <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('target_date') is-invalid @enderror"
                                    name="target_date" value="{{ old('target_date', $selectedDate) }}" required>
                                @error('target_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Jumlah Target <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01"
                                        class="form-control @error('planned_qty') is-invalid @enderror" name="planned_qty"
                                        value="{{ old('planned_qty') }}" placeholder="0.00" required>
                                    <span class="input-group-text" id="unit-display">Unit</span>
                                </div>
                                @error('planned_qty')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Nama Tim</label>
                                <input type="text" class="form-control @error('assigned_team') is-invalid @enderror"
                                    name="assigned_team" value="{{ old('assigned_team') }}" placeholder="Contoh: Tim A">
                                @error('assigned_team')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" name="notes" rows="3"
                                placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Info:</strong> Target akan berstatus "pending" sampai foreman mengirimkan laporan.
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('daily-targets.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Simpan Target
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
            // Update unit display ketika aktivitas dipilih
            $('#activity_id').change(function() {
                var selected = $(this).find('option:selected');
                var unit = selected.data('unit') || 'Unit';
                $('#unit-display').text(unit);
            });

            // Trigger change untuk set unit awal
            $('#activity_id').trigger('change');
        });
    </script>
@endpush
