{{-- resources/views/activities/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah Aktivitas Baru')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon success me-3">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Tambah Aktivitas Baru</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-tasks me-2"></i>
                        Lengkapi formulir untuk menambah aktivitas proyek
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
                    Form Tambah Aktivitas
                </div>
                <div class="card-body">
                    <form action="{{ route('activities.store') }}" method="POST" id="activityForm">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Pilih Proyek <span class="text-danger">*</span></label>
                            <select class="form-select @error('project_id') is-invalid @enderror" name="project_id"
                                id="project_id" required>
                                <option value="">-- Pilih Proyek --</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" data-code="{{ $project->code }}"
                                        {{ old('project_id', $selectedProject) == $project->id ? 'selected' : '' }}>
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
                                <div class="input-group">
                                    <input type="text" class="form-control @error('code') is-invalid @enderror"
                                        name="code" id="code" value="{{ old('code') }}"
                                        placeholder="Akan terisi otomatis" readonly required>
                                    <button class="btn btn-outline-primary" type="button" id="refreshCode">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Kode akan digenerate otomatis berdasarkan proyek</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Nama Aktivitas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    name="name" id="name" value="{{ old('name') }}" placeholder="Nama aktivitas"
                                    required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Optional: Pilih Kategori untuk generate kode yang lebih spesifik
                                <div class="mb-3">
                                    <label class="form-label">Kategori (Opsional)</label>
                                    <select class="form-select" id="category">
                                        <option value="">-- Tanpa Kategori --</option>
                                        <option value="STR">Struktur (STR)</option>
                                        <option value="ARC">Arsitektur (ARC)</option>
                                        <option value="MEP">MEP (MEP)</option>
                                        <option value="FIN">Finishing (FIN)</option>
                                        <option value="SIP">Sipil (SIP)</option>
                                    </select>
                                    <small class="text-muted">Pilih kategori untuk format kode: [PROYEK]-[KATEGORI]-[NO]</small>
                                </div>-->

                        <!-- Rest of the form (deskripsi, unit, target, dll) -->
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" name="description" rows="3"
                                placeholder="Deskripsi aktivitas">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Unit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('unit') is-invalid @enderror"
                                    name="unit" value="{{ old('unit') }}" placeholder="Contoh: m3, m2, unit" required>
                                @error('unit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Total Target <span class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('planned_qty_total') is-invalid @enderror"
                                    name="planned_qty_total" value="{{ old('planned_qty_total') }}" placeholder="0.00"
                                    required>
                                @error('planned_qty_total')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" name="status" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="planned" {{ old('status') == 'planned' ? 'selected' : '' }}>Planned
                                    </option>
                                    <option value="in_progress" {{ old('status') == 'in_progress' ? 'selected' : '' }}>In
                                        Progress</option>
                                    <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>
                                        Completed</option>
                                    <option value="delayed" {{ old('status') == 'delayed' ? 'selected' : '' }}>Delayed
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
                                <input type="date"
                                    class="form-control @error('planned_start_date') is-invalid @enderror"
                                    name="planned_start_date" value="{{ old('planned_start_date') }}">
                                @error('planned_start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Target Selesai</label>
                                <input type="date" class="form-control @error('planned_end_date') is-invalid @enderror"
                                    name="planned_end_date" value="{{ old('planned_end_date') }}">
                                @error('planned_end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Info:</strong> Progress aktivitas akan terupdate otomatis berdasarkan laporan harian.
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('activities.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Simpan Aktivitas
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
            let isLoading = false;

            // Fungsi untuk generate kode
            function generateCode() {
                const projectId = $('#project_id').val();
                const category = $('#category').val();

                if (!projectId) {
                    $('#code').val('');
                    return;
                }

                if (isLoading) return;

                isLoading = true;
                $('#code').val('Menggenerate...');
                $('#refreshCode').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                let url = '';
                if (category) {
                    url = `/activities/generate-code/${projectId}/${category}`;
                } else {
                    url = `/activities/generate-code/${projectId}`;
                }

                $.ajax({
                    url: url,
                    method: 'GET',
                    success: function(response) {
                        if (response.success) {
                            $('#code').val(response.code);
                        } else {
                            $('#code').val('Gagal generate');
                            Swal.fire('Error', response.error || 'Gagal generate kode', 'error');
                        }
                    },
                    error: function(xhr) {
                        $('#code').val('Gagal generate');
                        Swal.fire('Error', 'Gagal generate kode aktivitas', 'error');
                    },
                    complete: function() {
                        isLoading = false;
                        $('#refreshCode').prop('disabled', false).html(
                            '<i class="fas fa-sync-alt"></i>');
                    }
                });
            }

            // Generate kode saat proyek dipilih
            $('#project_id').change(function() {
                generateCode();
            });

            // Generate kode saat kategori dipilih
            $('#category').change(function() {
                generateCode();
            });

            // Refresh kode manual
            $('#refreshCode').click(function() {
                generateCode();
            });

            // Auto-generate saat halaman load jika proyek sudah terpilih
            if ($('#project_id').val()) {
                generateCode();
            }

            // Validasi form sebelum submit
            $('#activityForm').submit(function(e) {
                if (!$('#code').val() || $('#code').val() === 'Menggenerate...' || $('#code').val() ===
                    'Gagal generate') {
                    e.preventDefault();
                    Swal.fire('Error', 'Kode aktivitas belum digenerate', 'error');
                    return false;
                }
                return true;
            });
        });
    </script>
@endpush
