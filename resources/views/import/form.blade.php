{{-- resources/views/import/form.blade.php --}}
@extends('layouts.app')

@section('title', 'Import Data Target Harian')

@section('content')
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">
                <i class="fas fa-file-import me-2"></i>
                Import Data Target Harian
            </h2>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-upload me-2"></i>
                    Upload File Excel
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                            @if (session('errors'))
                                <hr>
                                <ul class="mb-0">
                                    @foreach (session('errors') as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-times-circle me-2"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form action="{{ route('import.daily-target') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="project_id" class="form-label">Pilih Proyek <span
                                    class="text-danger">*</span></label>
                            <select class="form-select @error('project_id') is-invalid @enderror" id="project_id"
                                name="project_id" required>
                                <option value="">-- Pilih Proyek --</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}"
                                        {{ old('project_id') == $project->id ? 'selected' : '' }}>
                                        {{ $project->code }} - {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label">File Excel <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file"
                                name="file" accept=".xlsx,.xls" required>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Format file: .xlsx, .xls (Maksimal 5MB)
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('export.template') }}" class="btn btn-info me-md-2">
                                <i class="fas fa-download me-2"></i>
                                Download Template
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>
                                Import Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-info-circle me-2"></i>
                    Petunjuk Import
                </div>
                <div class="card-body">
                    <h6>Format File Excel:</h6>
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Kolom</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>kode_aktivitas</code></td>
                                <td>Kode aktivitas (harus ada di database)</td>
                            </tr>
                            <tr>
                                <td><code>foreman</code></td>
                                <td>Nama foreman (harus ada di database)</td>
                            </tr>
                            <tr>
                                <td><code>tanggal</code></td>
                                <td>Format: YYYY-MM-DD</td>
                            </tr>
                            <tr>
                                <td><code>target</code></td>
                                <td>Angka (desimal dengan titik)</td>
                            </tr>
                            <tr>
                                <td><code>tim</code></td>
                                <td>Nama tim (opsional)</td>
                            </tr>
                            <tr>
                                <td><code>catatan</code></td>
                                <td>Catatan tambahan (opsional)</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Perhatian:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Baris pertama harus berisi header</li>
                            <li>Pastikan kode aktivitas dan nama foreman sesuai dengan database</li>
                            <li>Maksimal 100 baris per import</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
