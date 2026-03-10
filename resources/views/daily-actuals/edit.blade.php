{{-- resources/views/daily-actuals/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Edit Laporan Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon warning me-3">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Edit Laporan Harian</h2>
                    <p class="text-muted mb-0">
                        <i class="fas fa-clipboard-check me-2"></i>
                        {{ $actual->project_name }} - {{ $actual->activity_code }}: {{ $actual->activity_name }}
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
                    Form Edit Laporan Harian
                </div>
                <div class="card-body">
                    <!-- Info Target -->
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <small>Tanggal Target</small>
                                <h6>{{ date('d/m/Y', strtotime($actual->target_date)) }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Target</small>
                                <h6>{{ number_format($actual->planned_qty, 2) }} {{ $actual->unit }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Foreman</small>
                                <h6>{{ $actual->foreman_name }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Tim</small>
                                <h6>{{ $actual->assigned_team ?? '-' }}</h6>
                            </div>
                        </div>
                    </div>

                    <!-- Form Edit - SEMUA INPUT HARUS ADA DI DALAM FORM INI -->
                    <form action="{{ route('daily-actuals.update', $actual->id) }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Input Utama -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label>Jumlah Aktual <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" name="actual_qty"
                                    value="{{ old('actual_qty', $actual->actual_qty) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label>Progress (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" name="progress_percent"
                                    value="{{ old('progress_percent', $actual->progress_percent) }}" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label>Tenaga Kerja</label>
                                <input type="number" class="form-control" name="manpower"
                                    value="{{ old('manpower', $actual->manpower) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label>Jumlah Alat</label>
                                <input type="number" class="form-control" name="equipment"
                                    value="{{ old('equipment', $actual->equipment) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label>Jam Kerja</label>
                                <input type="number" step="0.5" class="form-control" name="working_hours"
                                    value="{{ old('working_hours', $actual->working_hours) }}" required>
                            </div>
                        </div>

                        <!-- GPS Location Card - LANGSUNG DI DALAM FORM -->
                        <div class="card bg-light mb-4">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-map-marker-alt me-2"></i>
                                Lokasi Pelaporan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-2">
                                            <label>Latitude</label>
                                            <input type="text" class="form-control" name="latitude" id="latitude"
                                                value="{{ old('latitude', $actual->latitude) }}" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label>Longitude</label>
                                            <input type="text" class="form-control" name="longitude" id="longitude"
                                                value="{{ old('longitude', $actual->longitude) }}" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label>Lokasi</label>
                                            <input type="text" class="form-control" name="location_name"
                                                id="location_name"
                                                value="{{ old('location_name', $actual->location_name) }}" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <button type="button" class="btn btn-info" id="getLocationBtn">
                                            <i class="fas fa-sync-alt me-2"></i>Update Lokasi
                                        </button>
                                        <small class="d-block text-muted mt-2">
                                            Klik untuk mengambil lokasi baru
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Foto Lama -->
                        @if (isset($photos) && count($photos) > 0)
                            <div class="mb-3">
                                <label>Foto yang Sudah Ada</label>
                                <div class="row">
                                    @foreach ($photos as $photo)
                                        <div class="col-md-3 mb-2">
                                            <img src="{{ $photo->file_path }}" class="img-fluid rounded"
                                                style="height: 80px; width: 100%; object-fit: cover;">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Upload Foto Baru -->
                        <div class="mb-3">
                            <label>Tambah Foto Baru (Opsional)</label>
                            <input type="file" name="photos[]" multiple class="form-control">
                            <small class="text-muted">Format: JPG, PNG (Max 5MB per foto)</small>
                        </div>

                        <!-- Catatan -->
                        <div class="mb-3">
                            <label>Catatan</label>
                            <textarea name="remarks" rows="3" class="form-control">{{ old('remarks', $actual->remarks) }}</textarea>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('daily-actuals.show', $actual->id) }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-warning">Update Laporan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('getLocationBtn').addEventListener('click', function() {
            const btn = this;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengambil Lokasi...';
            btn.disabled = true;

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;

                        // Update input fields
                        document.getElementById('latitude').value = lat.toFixed(8);
                        document.getElementById('longitude').value = lng.toFixed(8);

                        // Get address from OpenStreetMap
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                            .then(response => response.json())
                            .then(data => {
                                document.getElementById('location_name').value = data.display_name ||
                                    'Alamat tidak ditemukan';
                                console.log('GPS Updated:', lat, lng, data.display_name);
                            })
                            .catch(() => {
                                document.getElementById('location_name').value =
                                    'Alamat tidak dapat diambil';
                            });

                        btn.innerHTML = '<i class="fas fa-check me-2"></i>Lokasi Didapatkan';
                        btn.classList.remove('btn-info');
                        btn.classList.add('btn-success');

                        setTimeout(() => {
                            btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Update Lokasi';
                            btn.classList.remove('btn-success');
                            btn.classList.add('btn-info');
                            btn.disabled = false;
                        }, 3000);
                    },
                    function(error) {
                        let message = 'Gagal: ';
                        if (error.code === 1) message += 'Izin ditolak';
                        else if (error.code === 2) message += 'Lokasi tidak tersedia';
                        else if (error.code === 3) message += 'Timeout';

                        alert(message);

                        btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Update Lokasi';
                        btn.disabled = false;
                    }, {
                        enableHighAccuracy: true,
                        timeout: 10000
                    }
                );
            } else {
                alert('Browser tidak mendukung GPS');
                btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Update Lokasi';
                btn.disabled = false;
            }
        });

        // Debug: tampilkan data yang akan dikirim saat form disubmit
        document.querySelector('form').addEventListener('submit', function(e) {
            console.log('Form submitted with GPS data:');
            console.log('Latitude:', document.getElementById('latitude').value);
            console.log('Longitude:', document.getElementById('longitude').value);
            console.log('Location:', document.getElementById('location_name').value);
        });
    </script>
@endpush
