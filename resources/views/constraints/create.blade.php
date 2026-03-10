{{-- resources/views/constraints/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Laporkan Kendala - TIMNESS')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <div class="stat-icon warning me-3">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h2 class="mb-1 fw-bold">Laporkan Kendala - TIMNESS</h2>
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
                <div class="card-header bg-warning text-white">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    Form Laporan Kendala - Metode TIMNESS
                </div>
                <div class="card-body">
                    <!-- Info Target -->
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted">Tanggal Target</small>
                                <h6>{{ date('d/m/Y', strtotime($target->target_date)) }}</h6>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Target</small>
                                <h6>{{ (int) $target->planned_qty }} {{ $target->unit }}</h6>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Foreman</small>
                                <h6>{{ $target->foreman_name }}</h6>
                            </div>
                        </div>
                    </div>

                    <!-- TIMNESS Info Card -->
                    <div class="card bg-light mb-4">
                        <div class="card-header bg-secondary text-white">
                            <i class="fas fa-info-circle me-2"></i>
                            Kategori TIMNESS
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-secondary">T</span> Tools</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-info">I</span> Information</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-warning">M</span> Material</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-primary">N</span> Manpower</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-danger">E</span> Equipment</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-success">S</span> Safety</div>
                                <div class="col-3 col-md-1 mb-2"><span class="badge bg-dark">S</span> Space</div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-lightbulb me-1"></i>
                                Pilih kategori yang paling sesuai dengan kendala yang Anda alami
                            </small>
                        </div>
                    </div>

                    <form action="{{ route('constraints.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="daily_target_id" value="{{ $target->id }}">

                        <div class="mb-3">
                            <label class="form-label">Kategori Kendala (TIMNESS) <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" name="category" required>
                                <option value="">-- Pilih Kategori TIMNESS --</option>
                                @foreach (App\Models\Constraint::CATEGORIES as $key => $category)
                                    <option value="{{ $key }}" {{ old('category') == $key ? 'selected' : '' }}>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tingkat Keparahan <span class="text-danger">*</span></label>
                            <select class="form-select @error('severity') is-invalid @enderror" name="severity" required>
                                <option value="">-- Pilih Tingkat Keparahan --</option>
                                @foreach (App\Models\Constraint::SEVERITIES as $key => $severity)
                                    <option value="{{ $key }}" {{ old('severity') == $key ? 'selected' : '' }}>
                                        {{ $severity }}
                                    </option>
                                @endforeach
                            </select>
                            @error('severity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi Kendala <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('description') is-invalid @enderror" name="description" rows="5"
                                placeholder="Jelaskan kendala yang terjadi secara detail...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Minimal 10 karakter. Jelaskan apa yang terjadi, penyebab, dan
                                dampaknya terhadap pekerjaan.</small>
                        </div>

                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Info TIMNESS:</strong> Kendala akan dikategorikan berdasarkan 7 aspek sumber daya
                            (Tools, Information, Material, Manpower, Equipment, Safety, Space). Status awal "Open" dan akan
                            ditindaklanjuti oleh tim terkait.
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-paper-plane me-2"></i>Laporkan Kendala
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
            // Tampilkan contoh berdasarkan kategori yang dipilih
            $('#category').change(function() {
                const category = $(this).val();
                if (category) {
                    // Bisa ambil dari data attribute atau API
                    const examples = {
                        'tools': 'Contoh: Kurangnya alat bor, theodolit rusak, waterpass tidak akurat',
                        'information': 'Contoh: Gambar tidak jelas, spesifikasi berubah, dokumen terlambat',
                        'material': 'Contoh: Besi beton telat, semen habis, pasir kotor',
                        'manpower': 'Contoh: Tukang batu tidak masuk, kurang tenaga las, operator sakit',
                        'equipment': 'Contoh: Crane rusak, mixer beton bermasalah, excavator mogok',
                        'safety': 'Contoh: APD tidak lengkap, rambu K3 kurang, prosedur tidak jelas',
                        'space': 'Contoh: Area kerja sempit, akses terbatas, penyimpanan tidak cukup'
                    };
                    $('#description').attr('placeholder', examples[category] || 'Jelaskan kendala...');
                }
            });
        });
    </script>
@endpush
