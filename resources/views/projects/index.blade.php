{{-- resources/views/projects/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Daftar Proyek')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="fw-bold">
                    <i class="fas fa-project-diagram me-2"></i>
                    Daftar Proyek
                </h2>
                <a href="{{ route('projects.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>
                    Tambah Proyek
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Proyek</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($projects as $project)
                        <tr>
                            <td><strong>{{ $project->code }}</strong></td>
                            <td>{{ $project->name }}</td>
                            <td>{{ $project->location ?? '-' }}</td>
                            <td>
                                <span
                                    class="badge bg-{{ $project->status == 'active' ? 'success' : ($project->status == 'completed' ? 'info' : 'warning') }}">
                                    {{ ucfirst($project->status) }}
                                </span>
                            </td>
                            <td>{{ $project->start_date ? date('d/m/Y', strtotime($project->start_date)) : '-' }}</td>
                            <td>{{ $project->end_date ? date('d/m/Y', strtotime($project->end_date)) : '-' }}</td>
                            <td>
                                <a href="{{ route('projects.show', $project->id) }}" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="confirmDelete('{{ route('projects.destroy', $project->id) }}')"
                                    class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.datatable').DataTable();
        });
    </script>
@endpush
