<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bank Mandiri Area Tasikmalaya</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }

        .login-container {
            display: flex;
            min-height: 100vh;
        }

        /* Left Showcase Column */
        .showcase-side {
            flex: 1.1;
            background: #1a3783;
            color: #ffffff;
            padding: 50px 60px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .showcase-side::after {
            content: '';
            position: absolute;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(247, 168, 0, 0.15) 0%, rgba(26, 55, 131, 0) 70%);
            bottom: -80px;
            right: -80px;
            pointer-events: none;
        }

        .brand-header {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo-icon {
            display: flex;
            align-items: center;
        }

        .brand-mandiri-logo {
            height: 48px;
            width: auto;
            display: block;
        }

        .brand-names h2 {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            color: #ffffff;
            line-height: 1.3;
        }

        .brand-names span {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.1em;
            color: #94a3b8;
        }

        .showcase-hero {
            max-width: 520px;
            margin: 40px 0;
        }

        .showcase-hero h1 {
            font-size: 38px;
            font-weight: 800;
            line-height: 1.25;
            color: #ffffff;
            margin-bottom: 28px;
        }

        .showcase-footer {
            font-size: 12.5px;
            color: #64748b;
        }

        /* Right Form Column */
        .form-side {
            flex: 0.9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 30px;
            background-color: #f1f5f9;
        }

        .login-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 42px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03);
            border: 1px solid #e2e8f0;
        }

        .login-card h2 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .login-card p.subtitle {
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 26px;
            line-height: 1.4;
        }

        .form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-control {
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 13.5px;
            border: 1px solid #cbd5e1;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: #1a3783;
            box-shadow: 0 0 0 3px rgba(26, 55, 131, 0.15);
        }

        .btn-bank-login {
            background-color: #1a3783;
            color: #ffffff;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px;
            font-size: 14.5px;
            border: none;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s ease;
        }

        .btn-bank-login:hover {
            background-color: #132860;
            color: #ffffff;
        }

        .login-footer-text {
            font-size: 11.5px;
            color: #94a3b8;
            text-align: center;
            margin-top: 24px;
            line-height: 1.4;
        }

        @media (max-width: 991.98px) {
            .showcase-side {
                display: none;
            }
            .form-side {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Showcase Side -->
        <div class="showcase-side">
            <div class="brand-header">
                <div class="brand-logo-icon">
                    <img src="{{ asset('Logo.jpg') }}" alt="Bank Mandiri" class="brand-mandiri-logo">
                </div>
                <div class="brand-names">
                    <h2>Bank Mandiri Area Tasikmalaya</h2>
                    <span>SISTEM CUTI PEGAWAI BANK</span>
                </div>
            </div>

            <div class="showcase-hero">
                <h1>Atur jadwal cuti pegawai dengan tertib dan transparan.</h1>
            </div>

            <div class="showcase-footer">
                Bank Mandiri Area Tasikmalaya • Internal Use Only
            </div>
        </div>

        <!-- Right Form Side -->
        <div class="form-side">
            <div class="login-card">
                <h2>Masuk ke Akun Anda</h2>
                <p class="subtitle">Gunakan NIP atau email dan password Anda. Anda akan diarahkan otomatis sesuai peran akun.</p>

                @if($errors->any())
                    <div class="alert alert-danger border-0 py-2 px-3 small rounded-3 mb-3">
                        <i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success border-0 py-2 px-3 small rounded-3 mb-3">
                        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="login">NIP / Email</label>
                        <input type="text" class="form-control" id="login" name="login"
                               value="{{ old('login') }}" placeholder="Masukkan NIP atau email"
                               autocomplete="username" autocapitalize="none" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="btn btn-bank-login">
                        <i class="bi bi-lock-fill"></i>
                        <span>Masuk</span>
                    </button>
                </form>

                <div class="login-footer-text">
                    Akun dikelola oleh Super Admin. Lupa akses? Hubungi Adam SP.
                </div>
            </div>
        </div>
    </div>
</body>
</html>

