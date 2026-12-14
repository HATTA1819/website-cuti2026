<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Employee Portal') - Bank Mandiri</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --portal-navy: #1a3783;
            --portal-navy-light: #122860;
            --portal-blue: #2563eb;
            --portal-cyan: #0284c7;
            --portal-green: #10b981;
            --portal-yellow: #f59e0b;
            --portal-red: #ef4444;
            --portal-bg: #f8fafc;
            --portal-border: #e2e8f0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--portal-bg);
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
            padding-bottom: 75px; /* space for bottom nav on mobile */
        }

        /* Top Header */
        .portal-header {
            background-color: #ffffff;
            border-bottom: 1px solid var(--portal-border);
            padding: 12px 20px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .portal-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .portal-brand-icon {
            width: 36px;
            height: 36px;
            background-color: #0b192c;
            color: #f59e0b;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .portal-brand-text h1 {
            font-size: 14.5px;
            font-weight: 700;
            color: #0b192c;
            margin: 0;
            line-height: 1.2;
        }

        .portal-brand-text span {
            font-size: 10px;
            font-weight: 600;
            color: #0284c7;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        /* Desktop Nav in Header */
        .desktop-nav {
            display: none;
            gap: 6px;
        }

        @media (min-width: 992px) {
            body {
                padding-bottom: 30px;
            }
            .desktop-nav {
                display: flex;
            }
        }

        .desktop-nav-link {
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .desktop-nav-link:hover {
            color: #0b192c;
            background-color: #f1f5f9;
        }

        .desktop-nav-link.active {
            color: #0b192c;
            background-color: #e2e8f0;
        }

        .desktop-nav-link.active i {
            color: #2563eb;
        }

        /* User Header Pill */
        .user-header-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: inherit;
        }

        .portal-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0b192c 0%, #1e3a8a 100%);
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .portal-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Bottom Navigation Bar for Mobile */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 64px;
            background: #ffffff;
            border-top: 1px solid var(--portal-border);
            display: flex;
            align-items: center;
            justify-content: space-around;
            z-index: 1040;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.04);
            padding: 0 8px;
        }

        @media (min-width: 992px) {
            .bottom-nav {
                display: none;
            }
        }

        .bottom-nav-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #64748b;
            font-size: 10.5px;
            font-weight: 600;
            padding: 6px 0;
            transition: color 0.15s ease;
        }

        .bottom-nav-item i {
            font-size: 20px;
            margin-bottom: 2px;
            transition: transform 0.15s ease;
        }

        .bottom-nav-item.active {
            color: var(--portal-navy);
        }

        .bottom-nav-item.active i {
            color: #2563eb;
            transform: translateY(-2px);
        }

        .bottom-nav-item.special-action {
            color: #ffffff;
        }

        .special-action-btn {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #0b192c 0%, #2563eb 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
            margin-top: -14px;
            border: 3px solid #ffffff;
        }

        /* Main Container */
        .portal-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px 16px;
        }

        /* Portal Cards */
        .portal-card {
            background-color: #ffffff;
            border: 1px solid var(--portal-border);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .portal-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .portal-card-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .portal-card-subtitle {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }

        /* Buttons */
        .btn-portal-primary {
            background: linear-gradient(135deg, #0b192c 0%, #162a45 100%);
            color: #ffffff;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            transition: all 0.2s ease;
        }

        .btn-portal-primary:hover {
            color: #ffffff;
            opacity: 0.95;
            transform: translateY(-1px);
        }

        /* Badge Status */
        .portal-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .portal-badge.pending {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .portal-badge.disetujui {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .portal-badge.ditolak {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .portal-badge.dibatalkan {
            background-color: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $user = Auth::user();
    @endphp

    <!-- Top Header -->
    <header class="portal-header">
        <div class="d-flex align-items-center justify-content-between max-w-1000 mx-auto" style="max-width: 1000px;">
            <!-- Brand: Bank Mandiri Logo -->
            <a href="{{ route('portal.dashboard') }}" class="portal-brand" style="text-decoration:none; display:flex; align-items:center; gap:10px;">
                <img src="{{ asset('Logo.jpg') }}"
                     alt="Bank Mandiri"
                     style="height:36px; width:auto; border-radius:6px; display:block; box-shadow:0 2px 6px rgba(0,0,0,0.12);"
                     loading="eager">
                <span class="portal-brand-portal-label"
                      style="font-size:10px; font-weight:700; letter-spacing:0.12em; color:#64748b; text-transform:uppercase; padding-top:2px; white-space:nowrap;">
                    Employee Portal
                </span>
            </a>

            <!-- Desktop Nav Links -->
            <nav class="desktop-nav">
                <a href="{{ route('portal.dashboard') }}" class="desktop-nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-house-door"></i>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('portal.kalender') }}" class="desktop-nav-link {{ request()->routeIs('portal.kalender*') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i>
                    <span>Kalender</span>
                </a>
                <a href="{{ route('portal.cuti.ajukan') }}" class="desktop-nav-link {{ request()->routeIs('portal.cuti.ajukan*') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i>
                    <span>Ajukan Cuti</span>
                </a>
                <a href="{{ route('portal.cuti.riwayat') }}" class="desktop-nav-link {{ request()->routeIs('portal.cuti.riwayat*') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat</span>
                </a>
                <a href="{{ route('portal.profil') }}" class="desktop-nav-link {{ request()->routeIs('portal.profil*') ? 'active' : '' }}">
                    <i class="bi bi-person"></i>
                    <span>Profil</span>
                </a>
            </nav>

            <!-- User Avatar & Logout -->
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('portal.profil') }}" class="user-header-pill">
                    <div class="portal-avatar">
                        @if($user->foto_url)
                            <img src="{{ $user->foto_url }}" alt="Foto {{ $user->name }}">
                        @else
                            {{ $user->initials }}
                        @endif
                    </div>
                    <div class="d-none d-sm-block text-start" style="line-height: 1.2;">
                        <div class="fw-semibold text-dark" style="font-size: 13px;">{{ $user->name }}</div>
                        <div class="text-muted" style="font-size: 11px;">{{ $user->nip }}</div>
                    </div>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Body -->
    <main class="portal-container">
        <!-- Flash Messages -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert" style="border-radius: 12px;">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <div class="small fw-medium">{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert" style="border-radius: 12px;">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                <div class="small fw-medium">{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius: 12px;">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                    <strong class="small">Perhatian:</strong>
                </div>
                <ul class="mb-0 ps-4 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Bottom Navigation Bar (Mobile only) -->
    <nav class="bottom-nav">
        <!-- 1. Beranda -->
        <a href="{{ route('portal.dashboard') }}" class="bottom-nav-item {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('portal.dashboard') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
            <span>Beranda</span>
        </a>

        <!-- 2. Kalender -->
        <a href="{{ route('portal.kalender') }}" class="bottom-nav-item {{ request()->routeIs('portal.kalender*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('portal.kalender*') ? 'bi-calendar-date-fill' : 'bi-calendar3' }}"></i>
            <span>Kalender</span>
        </a>

        <!-- 3. Ajukan Cuti (Special Action) -->
        <a href="{{ route('portal.cuti.ajukan') }}" class="bottom-nav-item special-action" title="Ajukan Cuti">
            <div class="special-action-btn">
                <i class="bi bi-plus-lg"></i>
            </div>
            <span style="color: #0b192c; font-weight: 700;">Ajukan</span>
        </a>

        <!-- 4. Riwayat -->
        <a href="{{ route('portal.cuti.riwayat') }}" class="bottom-nav-item {{ request()->routeIs('portal.cuti.riwayat*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('portal.cuti.riwayat*') ? 'bi-clock-fill' : 'bi-clock-history' }}"></i>
            <span>Riwayat</span>
        </a>

        <!-- 5. Profil -->
        <a href="{{ route('portal.profil') }}" class="bottom-nav-item {{ request()->routeIs('portal.profil*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('portal.profil*') ? 'bi-person-fill' : 'bi-person' }}"></i>
            <span>Profil</span>
        </a>
    </nav>

    <!-- Bootstrap 5.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Notifikasi sukses hilang otomatis agar tidak menutupi konten di layar kecil
        document.querySelectorAll('.alert-success.alert-dismissible').forEach(function (el) {
            setTimeout(function () { bootstrap.Alert.getOrCreateInstance(el).close(); }, 4000);
        });
    </script>
    @stack('scripts')
</body>
</html>

