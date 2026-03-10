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
                    <!-- Info Target -->
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <small>Tanggal Target</small>
                                <h6>{{ date('d/m/Y', strtotime($target->target_date)) }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Target</small>
                                <h6>{{ number_format($target->planned_qty, 2) }} {{ $target->unit }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Tim</small>
                                <h6>{{ $target->assigned_team ?? '-' }}</h6>
                            </div>
                            <div class="col-md-3">
                                <small>Foreman</small>
                                <h6>{{ Auth::user()->name }}</h6>
                            </div>
                        </div>
                    </div>

                    <!-- Form Input - SEMUA INPUT HARUS ADA DI DALAM FORM INI -->
                    <form action="{{ route('daily-actuals.store') }}" method="POST" enctype="multipart/form-data"
                        id="report-form">
                        @csrf
                        <input type="hidden" name="daily_target_id" value="{{ $target->id }}">
                        <input type="hidden" name="device_info" id="device-info">

                        <!-- Input Utama -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label>Jumlah Aktual <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" class="form-control" name="actual_qty"
                                        id="actual_qty" value="{{ old('actual_qty') }}" placeholder="0.00" required>
                                    <span class="input-group-text">{{ $target->unit }}</span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label>Progress (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" name="progress_percent"
                                    id="progress_percent" value="{{ old('progress_percent') }}" placeholder="0.00"
                                    min="0" max="100" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label>Tenaga Kerja</label>
                                <input type="number" class="form-control" name="manpower" id="manpower"
                                    value="{{ old('manpower', 0) }}" min="0" step="1" required>
                            </div>
                            <div class="col-md-4">
                                <label>Jumlah Alat</label>
                                <input type="number" class="form-control" name="equipment" id="equipment"
                                    value="{{ old('equipment', 0) }}" min="0" step="1" required>
                            </div>
                            <div class="col-md-4">
                                <label>Jam Kerja</label>
                                <input type="number" step="0.5" class="form-control" name="working_hours"
                                    id="working_hours" value="{{ old('working_hours', 8) }}" min="0" max="24"
                                    required>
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
                                                value="{{ old('latitude') }}" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label>Longitude</label>
                                            <input type="text" class="form-control" name="longitude" id="longitude"
                                                value="{{ old('longitude') }}" readonly>
                                        </div>
                                        <div class="mb-2">
                                            <label>Lokasi</label>
                                            <input type="text" class="form-control" name="location_name"
                                                id="location_name" value="{{ old('location_name') }}" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <button type="button" class="btn btn-info" id="getLocationBtn">
                                            <i class="fas fa-map-marker-alt me-2"></i>Ambil Lokasi
                                        </button>
                                        <small class="d-block text-muted mt-2">
                                            Klik untuk mengambil lokasi
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Foto -->
                        <div class="mb-4">
                            <label>Dokumentasi Foto</label>
                            <div class="card border-0 bg-light">
                                <div class="card-body">
                                    <input type="file" name="photos[]" id="file-input" multiple accept="image/*"
                                        class="form-control mb-3">
                                    <small class="text-muted">Format: JPG, PNG (Max 5MB per foto, Max 10 foto)</small>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="mb-3">
                            <label>Catatan / Keterangan</label>
                            <textarea class="form-control" name="remarks" rows="3" placeholder="Catatan tambahan (opsional)">{{ old('remarks') }}</textarea>
                        </div>

                        <!-- Timestamp Info -->
                        <div class="alert alert-info mb-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <i class="fas fa-clock me-2"></i>
                                    <strong>Waktu Pelaporan:</strong>
                                    <span id="current-timestamp">{{ date('d/m/Y H:i:s') }}</span>
                                </div>
                                <div class="col-md-6">
                                    <i class="fas fa-mobile-alt me-2"></i>
                                    <strong>Device:</strong>
                                    <span id="device-name">Web Browser</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-success" id="submit-btn">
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
            // ==================== DEVICE INFO ====================
            function getDeviceInfo() {
                const info = {
                    userAgent: navigator.userAgent,
                    platform: navigator.platform,
                    language: navigator.language,
                    screenWidth: screen.width,
                    screenHeight: screen.height,
                    timestamp: new Date().toISOString()
                };
                $('#device-info').val(JSON.stringify(info));

                if (navigator.userAgent.includes('Mobile')) {
                    $('#device-name').text('Mobile Device');
                } else {
                    $('#device-name').text('Desktop/Laptop');
                }
            }
            getDeviceInfo();

            // ==================== GET LOCATION ====================
            $('#getLocationBtn').on('click', function() {
                const btn = $(this);
                btn.html('<i class="fas fa-spinner fa-spin me-2"></i>Mengambil Lokasi...').prop('disabled',
                    true);

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;

                            // Update input fields
                            $('#latitude').val(lat.toFixed(8));
                            $('#longitude').val(lng.toFixed(8));

                            // Get address from OpenStreetMap
                            $.get(
                                    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                                .done(function(data) {
                                    $('#location_name').val(data.display_name ||
                                        'Alamat tidak ditemukan');
                                    console.log('GPS Updated:', lat, lng, data.display_name);
                                })
                                .fail(function() {
                                    $('#location_name').val('Alamat tidak dapat diambil');
                                });

                            btn.html('<i class="fas fa-check me-2"></i>Lokasi Didapatkan').removeClass(
                                'btn-info').addClass('btn-success');

                            setTimeout(() => {
                                btn.html(
                                        '<i class="fas fa-map-marker-alt me-2"></i>Ambil Lokasi'
                                        ).prop('disabled', false)
                                    .removeClass('btn-success').addClass('btn-info');
                            }, 3000);
                        },
                        function(error) {
                            let message = 'Gagal: ';
                            if (error.code === 1) message += 'Izin ditolak';
                            else if (error.code === 2) message += 'Lokasi tidak tersedia';
                            else if (error.code === 3) message += 'Timeout';

                            alert(message);

                            btn.html('<i class="fas fa-map-marker-alt me-2"></i>Ambil Lokasi').prop(
                                'disabled', false);
                        }, {
                            enableHighAccuracy: true,
                            timeout: 10000
                        }
                    );
                } else {
                    alert('Browser tidak mendukung GPS');
                    btn.html('<i class="fas fa-map-marker-alt me-2"></i>Ambil Lokasi').prop('disabled',
                        false);
                }
            });

            // ==================== AUTO CALCULATE PROGRESS ====================
            $('#actual_qty').on('input', function() {
                var target = {{ $target->planned_qty }};
                var actual = $(this).val() || 0;
                var progress = (actual / target) * 100;

                if (progress > 100) progress = 100;
                if (progress < 0) progress = 0;

                $('#progress_percent').val(progress.toFixed(2));
            });

            // ==================== DEBUG: TAMPILKAN DATA SAAT SUBMIT ====================
            $('#report-form').on('submit', function() {
                console.log('Form submitted with GPS data:');
                console.log('Latitude:', $('#latitude').val());
                console.log('Longitude:', $('#longitude').val());
                console.log('Location:', $('#location_name').val());
                console.log('Device Info:', $('#device-info').val());

                // Biarkan form submit secara normal
                return true;
            });

            // ==================== UPDATE TIMESTAMP ====================
            setInterval(function() {
                const now = new Date();
                const formatted = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
                $('#current-timestamp').text(formatted);
            }, 1000);
        });
    </script>
@endpush
