{{-- resources/views/daily-actuals/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail Laporan Harian')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div>
                        <h2 class="mb-1 fw-bold">Detail Laporan Harian</h2>
                        <p class="text-muted mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            {{ date('d/m/Y', strtotime($actual->target_date)) }}
                            <span class="mx-2">|</span>
                            <i class="fas fa-user me-2"></i>
                            {{ $actual->foreman_name }}
                        </p>
                    </div>
                </div>
                <div>
                    @php
                        $achievement = ($actual->actual_qty / $actual->planned_qty) * 100;
                    @endphp
                    <span
                        class="badge bg-{{ $achievement >= 100 ? 'success' : ($achievement >= 80 ? 'warning' : 'danger') }} p-3">
                        <i class="fas fa-chart-line me-2"></i>
                        Pencapaian: {{ number_format($achievement, 2) }}%
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informasi Target -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-bullseye me-2"></i>
                    Informasi Target
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td width="35%">Proyek:</td>
                            <td class="fw-bold">{{ $actual->project_name }}</td>
                        </tr>
                        <tr>
                            <td>Aktivitas:</td>
                            <td class="fw-bold">{{ $actual->activity_code }} - {{ $actual->activity_name }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal Target:</td>
                            <td>{{ date('d/m/Y', strtotime($actual->target_date)) }}</td>
                        </tr>
                        <tr>
                            <td>Target Quantity:</td>
                            <td class="fw-bold">{{ number_format($actual->planned_qty, 2) }} {{ $actual->unit }}</td>
                        </tr>
                        <tr>
                            <td>Foreman:</td>
                            <td>{{ $actual->foreman_name }}</td>
                        </tr>
                        <tr>
                            <td>Tim:</td>
                            <td>{{ $actual->assigned_team ?? '-' }}</td>
                        </tr>
                        @if ($actual->target_notes)
                            <tr>
                                <td>Catatan Target:</td>
                                <td><em>{{ $actual->target_notes }}</em></td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- Informasi Laporan -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-clipboard-check me-2"></i>
                    Informasi Laporan
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td width="40%">Actual Quantity:</td>
                            <td class="fw-bold text-success">{{ number_format($actual->actual_qty, 2) }}
                                {{ $actual->unit }}</td>
                        </tr>
                        <tr>
                            <td>Progress:</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1" style="height: 10px;">
                                        <div class="progress-bar bg-{{ $actual->progress_percent >= 100 ? 'success' : 'primary' }}"
                                            style="width: {{ $actual->progress_percent }}%"></div>
                                    </div>
                                    <span class="ms-2 fw-bold">{{ number_format($actual->progress_percent, 2) }}%</span>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>Tenaga Kerja:</td>
                            <td>{{ $actual->manpower }} orang</td>
                        </tr>
                        <tr>
                            <td>Peralatan:</td>
                            <td>{{ $actual->equipment }} unit</td>
                        </tr>
                        <tr>
                            <td>Jam Kerja:</td>
                            <td>{{ $actual->working_hours }} jam</td>
                        </tr>
                        <tr>
                            <td>Waktu Pelaporan:</td>
                            <td>{{ date('d/m/Y H:i:s', strtotime($actual->created_at)) }}</td>
                        </tr>
                        <tr>
                            <td>Terakhir Update:</td>
                            <td>{{ date('d/m/Y H:i:s', strtotime($actual->updated_at)) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Device & Sync Info (Jika Ada) -->
    @if ($actual->device_info || $actual->is_offline)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <i class="fas fa-mobile-alt me-2"></i>
                        Informasi Perangkat & Sinkronisasi
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @if ($actual->device_info)
                                @php
                                    $deviceInfo = json_decode($actual->device_info, true);
                                @endphp
                                <div class="col-md-6">
                                    <h6>Perangkat:</h6>
                                    <p class="mb-1">
                                        <i class="fas fa-desktop me-2"></i>
                                        Platform: {{ $deviceInfo['platform'] ?? 'Unknown' }}
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-globe me-2"></i>
                                        Browser:
                                        {{ $deviceInfo['userAgent'] ? substr($deviceInfo['userAgent'], 0, 50) . '...' : 'Unknown' }}
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-language me-2"></i>
                                        Language: {{ $deviceInfo['language'] ?? 'Unknown' }}
                                    </p>
                                </div>
                            @endif
                            <div class="col-md-6">
                                <h6>Status Sinkronisasi:</h6>
                                <p class="mb-1">
                                    <i
                                        class="fas fa-{{ $actual->sync_status == 'synced' ? 'check-circle text-success' : 'clock text-warning' }} me-2"></i>
                                    Status: {{ ucfirst($actual->sync_status) }}
                                </p>
                                @if ($actual->is_offline)
                                    <p class="mb-1">
                                        <i class="fas fa-wifi-slash text-warning me-2"></i>
                                        Dilaporkan saat offline
                                    </p>
                                @endif
                                @if ($actual->submitted_at)
                                    <p class="mb-1">
                                        <i class="fas fa-cloud-upload-alt me-2"></i>
                                        Dikirim: {{ date('d/m/Y H:i:s', strtotime($actual->submitted_at)) }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Photo Gallery Section -->
    @if (isset($photos) && count($photos) > 0)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-images me-2"></i>
                            Dokumentasi Foto ({{ count($photos) }})
                        </span>
                        <button type="button" class="btn btn-sm btn-light" onclick="openLightbox()">
                            <i class="fas fa-expand me-1"></i>Lihat Semua
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ($photos as $index => $photo)
                                <div class="col-md-3 col-6">
                                    <div class="photo-item position-relative" onclick="openLightbox({{ $index }})">
                                        <img src="{{ $photo->file_path }}" class="img-fluid rounded cursor-pointer"
                                            style="height: 180px; width: 100%; object-fit: cover; border: 3px solid {{ $photo->is_primary ? '#48bb78' : 'transparent' }};"
                                            loading="lazy">

                                        @if ($photo->is_primary)
                                            <span class="badge bg-success position-absolute top-0 start-0 m-2">
                                                <i class="fas fa-star me-1"></i>Primary
                                            </span>
                                        @endif

                                        @if (isset($photo->metadata) && isset(json_decode($photo->metadata, true)['gps']))
                                            <span class="badge bg-info position-absolute bottom-0 end-0 m-2">
                                                <i class="fas fa-map-marker-alt me-1"></i>GPS
                                            </span>
                                        @endif

                                        <div
                                            class="photo-info position-absolute bottom-0 start-0 w-100 p-2 bg-dark bg-opacity-50 text-white small d-none d-md-block">
                                            <i class="fas fa-camera me-1"></i>
                                            {{ date('d/m/Y H:i', strtotime($photo->created_at)) }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Location Info & Map -->
    @if ($actual->latitude && $actual->longitude)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-map-marked-alt me-2"></i>
                        Lokasi Pelaporan
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-5">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><i class="fas fa-map-pin text-danger me-2"></i> Latitude:</td>
                                        <td class="fw-bold">{{ $actual->latitude }}</td>
                                    </tr>
                                    <tr>
                                        <td><i class="fas fa-map-pin text-primary me-2"></i> Longitude:</td>
                                        <td class="fw-bold">{{ $actual->longitude }}</td>
                                    </tr>
                                    @if ($actual->location_name)
                                        <tr>
                                            <td><i class="fas fa-address-card me-2"></i> Alamat:</td>
                                            <td class="fw-bold">{{ $actual->location_name }}</td>
                                        </tr>
                                    @endif
                                </table>

                                <div class="mt-3">
                                    <a href="https://www.google.com/maps?q={{ $actual->latitude }},{{ $actual->longitude }}"
                                        target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="fab fa-google me-2"></i>Buka di Google Maps
                                    </a>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $actual->latitude }}&mlon={{ $actual->longitude }}#map=15/{{ $actual->latitude }}/{{ $actual->longitude }}"
                                        target="_blank" class="btn btn-outline-success btn-sm">
                                        <i class="fas fa-map me-2"></i>OpenStreetMap
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div id="map"
                                    style="height: 300px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Remarks Section -->
    @if ($actual->remarks)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <i class="fas fa-comment-dots me-2"></i>
                        Catatan / Keterangan
                    </div>
                    <div class="card-body">
                        <p class="mb-0" style="font-size: 1.1rem; white-space: pre-line;">{{ $actual->remarks }}</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="d-flex justify-content-between">
                <div>
                    <a href="{{ route('daily-targets.show', $actual->target_id) }}" class="btn btn-info me-2">
                        <i class="fas fa-eye me-2"></i>Lihat Target
                    </a>
                    {{-- Tombol Kembali yang cerdas --}}
                    @php
                        $previousUrl = url()->previous();
                        $isEditPage = str_contains($previousUrl, '/edit');
                    @endphp

                    @if ($isEditPage)
                        {{-- Jika dari halaman edit, kembali ke dashboard --}}
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    @else
                        {{-- Jika dari halaman lain, kembali ke halaman sebelumnya --}}
                        <a href="{{ $previousUrl }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Kembali
                        </a>
                    @endif
                </div>
                <div>
                    @if (Auth::user()->role == 'admin' ||
                            Auth::user()->role == 'engineer' ||
                            (Auth::user()->role == 'foreman' && Auth::id() == $actual->foreman_id))
                        <a href="{{ route('daily-actuals.edit', $actual->id) }}" class="btn btn-warning me-2">
                            <i class="fas fa-edit me-2"></i>Edit Laporan
                        </a>
                        <button type="button" class="btn btn-danger"
                            onclick="confirmDelete('{{ route('daily-actuals.destroy', $actual->id) }}', 'Laporan ini akan dihapus permanen!')">
                            <i class="fas fa-trash me-2"></i>Hapus Laporan
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-body p-0">
                    <div id="lightboxCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            @foreach ($photos ?? [] as $index => $photo)
                                <button type="button" data-bs-target="#lightboxCarousel"
                                    data-bs-slide-to="{{ $index }}" class="{{ $index == 0 ? 'active' : '' }}"
                                    aria-label="Slide {{ $index + 1 }}"></button>
                            @endforeach
                        </div>

                        <div class="carousel-inner">
                            @foreach ($photos ?? [] as $index => $photo)
                                <div class="carousel-item {{ $index == 0 ? 'active' : '' }}">
                                    <img src="{{ $photo->file_path }}" class="d-block w-100"
                                        style="max-height: 80vh; object-fit: contain;">
                                    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                                        <p class="mb-0">
                                            <i class="fas fa-camera me-2"></i>
                                            {{ $photo->file_name }}
                                            @if ($photo->is_primary)
                                                <span class="badge bg-success ms-2">Primary</span>
                                            @endif
                                        </p>
                                        <small>{{ date('d/m/Y H:i:s', strtotime($photo->created_at)) }}</small>
                                        @if (isset($photo->metadata))
                                            @php
                                                $meta = json_decode($photo->metadata, true);
                                            @endphp
                                            @if (isset($meta['gps']))
                                                <small class="d-block">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    GPS: {{ $meta['gps']['lat'] }}, {{ $meta['gps']['lng'] }}
                                                </small>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button class="carousel-control-prev" type="button" data-bs-target="#lightboxCarousel"
                            data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#lightboxCarousel"
                            data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    </div>
                </div>
                <div class="text-center mt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .photo-item {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .photo-item:hover {
            transform: scale(1.03);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .photo-item img {
            transition: all 0.3s ease;
        }

        .photo-item:hover .photo-info {
            opacity: 1 !important;
            transform: translateY(0) !important;
        }

        .photo-info {
            opacity: 0;
            transform: translateY(100%);
            transition: all 0.3s ease;
        }

        #map {
            z-index: 1;
        }

        .carousel-item img {
            background-color: #1a1a1a;
        }

        .modal-content.bg-transparent {
            background: transparent !important;
        }

        .carousel-caption {
            background: rgba(0, 0, 0, 0.7);
            border-radius: 10px;
            bottom: 20px;
        }

        .leaflet-popup-content {
            font-family: 'Inter', sans-serif;
            font-size: 12px;
        }

        .cursor-pointer {
            cursor: pointer;
        }
    </style>
@endpush

@push('scripts')
    <script>
        let lightboxModal;
        let currentSlide = 0;

        $(document).ready(function() {
            lightboxModal = new bootstrap.Modal(document.getElementById('lightboxModal'));

            @if ($actual->latitude && $actual->longitude)
                loadMap();
            @endif
        });

        function openLightbox(index = 0) {
            const carousel = document.querySelector('#lightboxCarousel');
            const carouselInstance = bootstrap.Carousel.getOrCreateInstance(carousel);
            carouselInstance.to(index);
            lightboxModal.show();
        }

        function loadMap() {
            if (!$('#leaflet-css').length) {
                $('head').append(
                    '<link id="leaflet-css" rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />'
                );
            }

            if (typeof L === 'undefined') {
                $.getScript('https://unpkg.com/leaflet@1.7.1/dist/leaflet.js', initMap);
            } else {
                initMap();
            }
        }

        function initMap() {
            const lat = {{ $actual->latitude }};
            const lng = {{ $actual->longitude }};

            const map = L.map('map').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const marker = L.marker([lat, lng], {
                title: 'Lokasi Pelaporan'
            }).addTo(map);

            let popupContent = '<b>Lokasi Pelaporan</b><br>';
            popupContent += 'Lat: ' + lat.toFixed(6) + '<br>';
            popupContent += 'Lng: ' + lng.toFixed(6) + '<br>';
            @if ($actual->location_name)
                popupContent += '{{ $actual->location_name }}';
            @endif

            marker.bindPopup(popupContent).openPopup();
        }

        function confirmDelete(url, message) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire(
                                'Terhapus!',
                                'Laporan berhasil dihapus.',
                                'success'
                            ).then(() => {
                                window.location.href = '{{ route('dashboard') }}';
                            });
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Error!',
                                'Gagal menghapus laporan: ' + (xhr.responseJSON?.message ||
                                    'Unknown error'),
                                'error'
                            );
                        }
                    });
                }
            });
        }

        $(document).keydown(function(e) {
            if ($('#lightboxModal').hasClass('show')) {
                if (e.key === 'ArrowLeft') {
                    $('#lightboxCarousel').carousel('prev');
                } else if (e.key === 'ArrowRight') {
                    $('#lightboxCarousel').carousel('next');
                } else if (e.key === 'Escape') {
                    lightboxModal.hide();
                }
            }
        });

        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        });

        document.addEventListener('touchend', e => {
            if (!$('#lightboxModal').hasClass('show')) return;

            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });

        function handleSwipe() {
            const swipeThreshold = 50;
            if (touchEndX < touchStartX - swipeThreshold) {
                $('#lightboxCarousel').carousel('next');
            } else if (touchEndX > touchStartX + swipeThreshold) {
                $('#lightboxCarousel').carousel('prev');
            }
        }
    </script>
@endpush
