{{-- resources/views/activities/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Edit Aktivitas')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon warning me-3">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Edit Aktivitas</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-tasks me-2"></i>
                        {{ $activity->code }} - {{ $activity->name }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <i class="fas fa-edit me-2"></i>
                    Form Edit Aktivitas
                </div>
                <div class="card-body">
                    <form action="{{ route('activities.update', $activity->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Pilih Proyek <span class="text-danger">*</span></label>
                            <select class="form-select @error('project_id') is-invalid @enderror" name="project_id"
                                required>
                                <option value="">-- Pilih Proyek --</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}"
                                        {{ old('project_id', $activity->project_id) == $project->id ? 'selected' : '' }}>
                                        {{ $project->code }} - {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Kode Aktivitas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('code') is-invalid @enderror"
                                    name="code" value="{{ old('code', $activity->code) }}" required>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Nama Aktivitas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    name="name" value="{{ old('name', $activity->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" name="description" rows="3">{{ old('description', $activity->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Unit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('unit') is-invalid @enderror"
                                    name="unit" value="{{ old('unit', $activity->unit) }}" required>
                                @error('unit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Total Target <span class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('planned_qty_total') is-invalid @enderror"
                                    name="planned_qty_total"
                                    value="{{ old('planned_qty_total', $activity->planned_qty_total) }}" required>
                                @error('planned_qty_total')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" name="status" required>
                                    <option value="planned"
                                        {{ old('status', $activity->status) == 'planned' ? 'selected' : '' }}>Planned
                                    </option>
                                    <option value="in_progress"
                                        {{ old('status', $activity->status) == 'in_progress' ? 'selected' : '' }}>In
                                        Progress</option>
                                    <option value="completed"
                                        {{ old('status', $activity->status) == 'completed' ? 'selected' : '' }}>Completed
                                    </option>
                                    <option value="delayed"
                                        {{ old('status', $activity->status) == 'delayed' ? 'selected' : '' }}>Delayed
                                    </option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Target Mulai</label>
                                <input type="date" class="form-control @error('planned_start_date') is-invalid @enderror"
                                    name="planned_start_date"
                                    value="{{ old('planned_start_date', $activity->planned_start_date) }}">
                                @error('planned_start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Target Selesai</label>
                                <input type="date" class="form-control @error('planned_end_date') is-invalid @enderror"
                                    name="planned_end_date"
                                    value="{{ old('planned_end_date', $activity->planned_end_date) }}">
                                @error('planned_end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Perhatian:</strong> Progress saat ini:
                            {{ number_format($activity->progress_percent, 2) }}%
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('activities.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save me-2"></i>Update Aktivitas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
