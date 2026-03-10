{{-- resources/views/profile/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Profile Saya')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon primary me-3">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Profile Saya</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-user me-2"></i>
                        Kelola informasi profile Anda
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-id-card me-2"></i>
                    Informasi Akun
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="stat-icon primary mx-auto" style="width: 80px; height: 80px; font-size: 40px;">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                    <h4>{{ $user->name }}</h4>
                    <p class="text-muted">
                        <span
                            class="badge bg-{{ $user->role == 'admin' ? 'danger' : ($user->role == 'engineer' ? 'warning' : ($user->role == 'foreman' ? 'success' : 'info')) }} p-2">
                            <i
                                class="fas fa-{{ $user->role == 'admin' ? 'crown' : ($user->role == 'engineer' ? 'tools' : ($user->role == 'foreman' ? 'hard-hat' : 'calendar')) }} me-1"></i>
                            {{ ucfirst($user->role) }}
                        </span>
                    </p>

                    <hr>

                    <table class="table table-sm text-start">
                        <tr>
                            <td><i class="fas fa-envelope text-primary me-2"></i>Email:</td>
                            <td class="fw-bold">{{ $user->email }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-phone text-success me-2"></i>Telepon:</td>
                            <td>{{ $user->phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-briefcase text-info me-2"></i>Posisi:</td>
                            <td>{{ $user->position ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-calendar text-warning me-2"></i>Member Since:</td>
                            <td>{{ date('d/m/Y', strtotime($user->created_at)) }}</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-clock text-secondary me-2"></i>Last Update:</td>
                            <td>{{ date('d/m/Y H:i', strtotime($user->updated_at)) }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @if ($stats)
                <div class="card mt-3">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-chart-simple me-2"></i>
                        Statistik Foreman
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-value">{{ $stats->total_targets ?? 0 }}</div>
                                <small class="text-muted">Target</small>
                            </div>
                            <div class="col-4">
                                <div class="stat-value">{{ $stats->total_reports ?? 0 }}</div>
                                <small class="text-muted">Laporan</small>
                            </div>
                            <div class="col-4">
                                <div class="stat-value">{{ $stats->total_constraints ?? 0 }}</div>
                                <small class="text-muted">Kendala</small>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-edit me-2"></i>
                    Edit Profile
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    name="name" value="{{ old('name', $user->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="{{ $user->email }}" readonly disabled>
                                <small class="text-muted">Email tidak dapat diubah</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" name="phone"
                                value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 081234567890">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>
                        <h5 class="mb-3">Ubah Password <small class="text-muted">(Opsional)</small></h5>

                        <div class="mb-3">
                            <label class="form-label">Password Saat Ini</label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                name="current_password">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Password Baru</label>
                                <input type="password" class="form-control @error('new_password') is-invalid @enderror"
                                    name="new_password">
                                @error('new_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" name="new_password_confirmation">
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Password harus minimal 8 karakter dan kombinasi huruf dan angka
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
