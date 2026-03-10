{{-- resources/views/auth/login.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Daily Reporting System</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --soft-blue: #667eea;
            --soft-purple: #764ba2;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Background Animation */
        .bg-bubbles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            backdrop-filter: blur(5px);
            animation: float 8s infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-20px) rotate(10deg);
            }
        }

        /* Login Card */
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            padding: 50px;
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-wrapper {
            width: 80px;
            height: 80px;
            background: var(--gradient-1);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .logo-wrapper i {
            font-size: 40px;
            color: white;
        }

        .login-header h3 {
            color: #2d3748;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .login-header p {
            color: #718096;
            font-size: 15px;
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
            display: block;
        }

        .input-group {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
        }

        .input-group:focus-within {
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .input-group-text {
            background: white;
            border: 1px solid #e2e8f0;
            border-right: none;
            color: #667eea;
            padding: 12px 15px;
        }

        .form-control {
            border: 1px solid #e2e8f0;
            border-left: none;
            padding: 12px 15px;
            font-size: 15px;
            background: white;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: #e2e8f0;
        }

        /* Button */
        .btn-login {
            background: var(--gradient-1);
            border: none;
            color: white;
            padding: 14px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 16px;
            width: 100%;
            margin-top: 20px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.3);
        }

        .btn-login i {
            margin-right: 8px;
            transition: transform 0.3s ease;
        }

        .btn-login:hover i {
            transform: translateX(5px);
        }

        /* Alert */
        .alert {
            border: none;
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            font-weight: 500;
            animation: shake 0.5s ease;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .alert i {
            margin-right: 10px;
        }

        .alert .btn-close {
            filter: brightness(0) invert(1);
        }

        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 30px;
            color: #a0aec0;
            font-size: 13px;
        }

        .login-footer i {
            color: #f5576c;
            animation: heartbeat 1.5s ease infinite;
        }

        @keyframes heartbeat {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        /* Demo Credentials */
        .demo-credentials {
            margin-top: 30px;
            padding: 20px;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 15px;
            border: 1px dashed rgba(102, 126, 234, 0.2);
        }

        .demo-credentials p {
            color: #4a5568;
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .credential-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #718096;
            padding: 5px 0;
        }

        .credential-item i {
            color: #667eea;
            width: 20px;
        }

        .credential-item .badge {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            padding: 3px 10px;
            border-radius: 50px;
            font-weight: 500;
        }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-bubbles">
        <div class="bubble" style="width: 300px; height: 300px; top: -100px; right: -100px;"></div>
        <div class="bubble" style="width: 200px; height: 200px; bottom: -50px; left: -50px;"></div>
        <div class="bubble" style="width: 150px; height: 150px; top: 200px; left: 100px;"></div>
    </div>

    <!-- Login Card -->
    <div class="login-card">
        <div class="login-header">
            <div class="logo-wrapper">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <h3>Welcome Back!</h3>
            <p>Silakan masuk ke akun Anda</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i>
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <input type="email" class="form-control" name="email" value="{{ old('email') }}"
                        placeholder="admin@drs.com" required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input type="password" class="form-control" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i>
                Masuk ke Dashboard
            </button>
        </form>

        <!-- Demo Credentials -->
        <div class="demo-credentials">
            <p><i class="fas fa-info-circle me-2"></i>Demo Credentials:</p>
            <div class="credential-item">
                <span><i class="fas fa-user-tie"></i> Admin</span>
                <span>admin@drs.com</span>
                <span class="badge">password</span>
            </div>
            <div class="credential-item">
                <span><i class="fas fa-user-cog"></i> Engineer</span>
                <span>engineer@drs.com</span>
                <span class="badge">password</span>
            </div>
            <div class="credential-item">
                <span><i class="fas fa-user-hard-hat"></i> Foreman</span>
                <span>foreman@drs.com</span>
                <span class="badge">password</span>
            </div>
            <div class="credential-item">
                <span><i class="fas fa-user-clock"></i> Scheduler</span>
                <span>scheduler@drs.com</span>
                <span class="badge">password</span>
            </div>
        </div>

        <div class="login-footer">
            <p>
                <i class="fas fa-clipboard-check me-1"></i>
                Daily Reporting System v1.0
                <i class="fas fa-heart mx-2"></i>
                Made with passion
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Auto-hide alert after 5 seconds
        setTimeout(function() {
            var alert = document.querySelector('.alert');
            if (alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            }
        }, 5000);
    </script>
</body>

</html>
