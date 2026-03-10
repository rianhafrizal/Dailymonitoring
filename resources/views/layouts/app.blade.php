{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Daily Reporting System')</title>

    <!-- Fonts - Menggunakan font yang soft -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Custom CSS dengan Gradasi -->
    <style>
        :root {
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --gradient-5: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --soft-blue: #667eea;
            --soft-purple: #764ba2;
            --soft-pink: #f093fb;
            --soft-peach: #f5576c;
            --soft-mint: #43e97b;
            --soft-cyan: #38f9d7;
            --text-primary: #2d3748;
            --text-secondary: #4a5568;
            --text-muted: #718096;
            --bg-light: #f7fafc;
            --white: #ffffff;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.02);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px rgba(0, 0, 0, 0.03);
        }

        body {
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Navbar Styling */
        .navbar {
            background: var(--gradient-1) !important;
            padding: 1rem 0;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .navbar-brand {
            font-weight: 600;
            font-size: 1.4rem;
            letter-spacing: -0.5px;
            color: white !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand i {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px;
            border-radius: 12px;
            margin-right: 10px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white !important;
            transform: translateY(-1px);
        }

        .nav-link i {
            margin-right: 6px;
            font-size: 0.9rem;
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            border-radius: 16px;
            box-shadow: var(--shadow-xl);
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-top: 10px;
        }

        .dropdown-item {
            border-radius: 12px;
            padding: 0.7rem 1rem;
            font-weight: 500;
            color: var(--text-primary);
            transition: all 0.2s ease;
        }

        .dropdown-item i {
            width: 20px;
            color: var(--soft-blue);
        }

        .dropdown-item:hover {
            background: var(--gradient-1);
            color: white;
            transform: translateX(5px);
        }

        .dropdown-item:hover i {
            color: white;
        }

        .dropdown-divider {
            margin: 0.5rem 0;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        /* Main Content */
        main {
            padding: 2rem 1.5rem;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, 0.03);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        .card-header.bg-primary {
            background: var(--gradient-1) !important;
            color: white;
        }

        .card-header.bg-success {
            background: var(--gradient-4) !important;
            color: white;
        }

        .card-header.bg-info {
            background: var(--gradient-3) !important;
            color: white;
        }

        .card-header.bg-warning {
            background: var(--gradient-5) !important;
            color: white;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Buttons */
        .btn {
            border: none;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary {
            background: var(--gradient-1);
            color: white;
        }

        .btn-primary:hover {
            background: var(--gradient-1);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: var(--gradient-4);
            color: white;
        }

        .btn-success:hover {
            background: var(--gradient-4);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(67, 233, 123, 0.4);
        }

        .btn-info {
            background: var(--gradient-3);
            color: white;
        }

        .btn-info:hover {
            background: var(--gradient-3);
            transform: translateY(-2px);
        }

        .btn-warning {
            background: var(--gradient-5);
            color: white;
        }

        .btn-warning:hover {
            background: var(--gradient-5);
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            background: transparent;
            border: 2px solid var(--soft-blue);
            color: var(--soft-blue);
        }

        .btn-outline-primary:hover {
            background: var(--gradient-1);
            border-color: transparent;
            color: white;
        }

        /* Tables */
        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: rgba(102, 126, 234, 0.05);
            border-bottom: 2px solid rgba(102, 126, 234, 0.2);
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem;
        }

        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            color: var(--text-primary);
            border-bottom: 1px solid rgba(0, 0, 0, 0.03);
        }

        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.02);
        }

        /* Badges */
        .badge {
            padding: 0.5rem 1rem;
            font-weight: 500;
            border-radius: 50px;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
        }

        .badge.bg-success {
            background: var(--gradient-4) !important;
        }

        .badge.bg-warning {
            background: var(--gradient-5) !important;
        }

        .badge.bg-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
        }

        .badge.bg-info {
            background: var(--gradient-3) !important;
        }

        /* Forms */
        .form-control,
        .form-select {
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 50px;
            padding: 0.7rem 1.2rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            color: var(--text-primary);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--soft-blue);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .input-group-text {
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 50px 0 0 50px;
            color: var(--soft-blue);
        }

        /* Alert */
        .alert {
            border: none;
            border-radius: 16px;
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .alert-success {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }

        .alert-info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        /* Dashboard Cards */
        .stat-card {
            padding: 1.5rem;
            border-radius: 20px;
            background: white;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-icon.success {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .stat-icon.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.2rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Pagination */
        .pagination {
            gap: 5px;
        }

        .page-link {
            border: none;
            border-radius: 50px !important;
            padding: 0.5rem 1rem;
            color: var(--text-secondary);
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--gradient-1);
            color: white;
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: var(--gradient-1);
            color: white;
        }

        /* Footer */
        .footer {
            margin-top: 3rem;
            padding: 1.5rem 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(10px);
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar-brand {
                font-size: 1.2rem;
            }

            .card-header {
                padding: 1rem;
            }

            .card-body {
                padding: 1rem;
            }

            .stat-card {
                margin-bottom: 1rem;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ url('/') }}">
                <i class="fas fa-clipboard-list me-2"></i>
                <span>Daily Reporting System</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    @auth
                        @if (Auth::user()->role == 'admin')
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('logs.index') }}">
                                    <i class="fas fa-history"></i>Activity Logs
                                </a>
                            </li>
                        @endif
                        @if (Auth::user()->role == 'admin' || Auth::user()->role == 'engineer')
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('projects.index') }}">
                                    <i class="fas fa-project-diagram"></i>Projects
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('activities.index') }}">
                                    <i class="fas fa-tasks"></i>Activities
                                </a>
                            </li>
                        @endif

                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dashboard') }}">
                                <i class="fas fa-chart-pie"></i>Dashboard
                            </a>
                        </li>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i>
                                <span>{{ Auth::user()->name }}</span>
                                <span class="badge bg-light text-dark ms-1">{{ ucfirst(Auth::user()->role) }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="fas fa-chart-pie"></i>Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item">
                                        <i class="fas fa-id-card"></i>Profile
                                    </a>
                                </li>
                                @if (Auth::user()->role == 'foreman')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('daily-targets.index') }}">
                                            <i class="fas fa-bullseye"></i>My Targets
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="fas fa-sign-out-alt"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        <div class="container-fluid fade-in">
            @yield('content')
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p class="mb-0">
                <i class="fas fa-clipboard-check me-2"></i>
                Daily Reporting System v1.0 |
                <i class="fas fa-code-branch mx-2"></i>
                Made with <i class="fas fa-heart text-danger"></i> for better project management
            </p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script></script>
    <script>
        // Global SweetAlert2 function
        window.showAlert = (type, message) => {
            Swal.fire({
                icon: type,
                title: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: 'rgba(255,255,255,0.95)',
                backdropFilter: 'blur(10px)'
            });
        };

        // Confirm delete function
        window.confirmDelete = (url, message = 'Data akan dihapus permanen!') => {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f5576c',
                cancelButtonColor: '#667eea',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal',
                background: 'rgba(255,255,255,0.95)',
                backdropFilter: 'blur(10px)',
                customClass: {
                    popup: 'rounded-4'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            showAlert('success', 'Data berhasil dihapus');
                            location.reload();
                        },
                        error: function() {
                            showAlert('error', 'Gagal menghapus data');
                        }
                    });
                }
            });
        };

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
    {{-- resources/views/layouts/app.blade.php --}}
    {{-- Di bagian bawah sebelum tutup body, tambahkan ini --}}

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{{ session('success') }}',
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: '{{ session('error') }}',
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    @endif

    @if (session('info'))
        <script>
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: '{{ session('info') }}',
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            let errors = '';
            @foreach ($errors->all() as $error)
                errors += '• {{ $error }}\n';
            @endforeach
            Swal.fire({
                icon: 'error',
                title: 'Validasi Gagal',
                text: errors
            });
        </script>
    @endif
    @stack('scripts')
</body>

</html>
