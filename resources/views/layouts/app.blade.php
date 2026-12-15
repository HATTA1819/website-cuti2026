<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Manajemen Cuti') - Bank Mandiri</title>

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
            --bank-navy: #1a3783;
            --bank-navy-dark: #122860;
            --bank-navy-light: #2546a3;
            --bank-gold: #f59e0b;
            --bank-gold-hover: #d97706;
            --bank-blue: #2563eb;
            --bank-green: #10b981;
            --bank-gray-bg: #f8fafc;
            --bank-card-border: #e2e8f0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bank-gray-bg);
            color: #1e293b;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        #sidebar {
            width: 270px;
            background: #1a3783;
            color: #dbeafe;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 20px 20px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }

        .brand-icon-box {
            width: 42px;
            height: 42px;
            background: #f59e0b;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0b192c;
            font-size: 22px;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);
        }

        .brand-text h1 {
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }

        .brand-text span {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #94a3b8;
            display: block;
            margin-top: 2px;
        }

        .sidebar-menu {
            padding: 18px 12px;
            flex-grow: 1;
            overflow-y: auto;
        }

        .menu-header {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #93c5fd;
            padding: 12px 14px 6px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            color: #e0e7ff;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            margin-bottom: 4px;
            position: relative;
        }

        .nav-link-custom i {
            font-size: 17px;
            width: 20px;
            text-align: center;
        }

        .nav-link-custom:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.12);
        }

        .nav-link-custom.active {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        .nav-link-custom.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 6px;
            bottom: 6px;
            width: 3.5px;
            background: #f59e0b;
            border-radius: 0 4px 4px 0;
        }

        .sidebar-footer {
            padding: 16px 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            font-size: 11px;
            color: #bfdbfe;
        }

        .sync-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            margin-right: 6px;
        }

        /* Main Content Layout */
        #main-wrapper {
            margin-left: 270px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        /* Top Header */
        .top-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .header-title-bar h2 {
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            margin: 0;
        }

        .header-date {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .role-pill {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .role-pill.superadmin {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .role-pill.admin1 {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .role-pill.pegawai {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 4px 6px;
            background: #f8fafc;
            border-radius: 30px;
            border: 1px solid #e2e8f0;
        }

        .avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #0b192c;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-meta {
            line-height: 1.2;
        }

        .user-meta .name {
            font-size: 12.5px;
            font-weight: 600;
            color: #0f172a;
        }

        .user-meta .nip {
            font-size: 10.5px;
            color: #64748b;
        }

        /* Content Container */
        .content-body {
            padding: 30px;
            flex-grow: 1;
        }

        /* Banking Cards */
        .card-bank {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-bank-header {
            padding: 18px 22px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-bank-body {
            padding: 22px;
        }

        /* Stat Cards */
        .stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
        }

        .stat-card.primary::before { background: #0b192c; }
        .stat-card.warning::before { background: #f59e0b; }
        .stat-card.success::before { background: #10b981; }
        .stat-card.danger::before { background: #ec4899; }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.primary { background: #f1f5f9; color: #0b192c; }
        .stat-icon.warning { background: #fef3c7; color: #d97706; }
        .stat-icon.success { background: #d1fae5; color: #059669; }
        .stat-icon.danger { background: #fce7f3; color: #db2777; }

        .stat-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 6px;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }

        .stat-sub {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 6px;
        }

        /* Buttons */
        .btn-bank-primary {
            background-color: var(--bank-navy);
            color: #ffffff;
            border: none;
            font-weight: 600;
            padding: 9px 20px;
            border-radius: 8px;
            transition: background 0.2s ease;
        }

        .btn-bank-primary:hover {
            background-color: var(--bank-navy-light);
            color: #ffffff;
        }

        .btn-bank-gold {
            background-color: var(--bank-gold);
            color: #0b192c;
            border: none;
            font-weight: 700;
            padding: 9px 20px;
            border-radius: 8px;
            transition: background 0.2s ease;
        }

        .btn-bank-gold:hover {
            background-color: var(--bank-gold-hover);
            color: #0b192c;
        }

        /* Badges */
        .badge-status {
            font-size: 12px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .badge-pending {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-disetujui {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .badge-ditolak {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .badge-dibatalkan {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        /* Tables */
        .table-bank {
            width: 100%;
            margin-bottom: 0;
        }

        .table-bank th {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            background: #f8fafc;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .table-bank td {
            font-size: 13px;
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .table-bank tr:hover td {
            background-color: #fbfcfe;
        }

        /* Mobile Sidebar toggle */
        @media (max-width: 991.98px) {
            #sidebar {
                transform: translateX(-100%);
            }
            #sidebar.show {
                transform: translateX(0);
            }
            #main-wrapper {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $authUser = Auth::user();
        // Format Indonesian Date: e.g. "Kamis, 12 November 2026"
        \Carbon\Carbon::setLocale('id');
        $currentDateFormatted = \Carbon\Carbon::now()->translatedFormat('l, d F Y');
    @endphp

    <!-- Sidebar -->
    <aside id="sidebar">
        <!-- Brand Header: Bank Mandiri -->
        <div class="sidebar-brand" style="flex-direction:column; align-items:flex-start; gap:6px; padding: 18px 20px 14px;">
            <a href="{{ route('dashboard') }}" style="display:block; text-decoration:none; line-height:1;">
                <img src="{{ asset('Logo.jpg') }}"
                     alt="Bank Mandiri"
                     style="height:34px; width:auto; display:block;"
                     loading="eager">
            </a>
            <span style="font-size:9px; font-weight:700; letter-spacing:0.14em; color:#bfdbfe; text-transform:uppercase; margin-top:4px;">LEAVE MANAGEMENT</span>
        </div>

        <!-- Navigation Menu -->
        <div class="sidebar-menu">
            @if($authUser->isAdmin())
                <div class="menu-header">MANAJEMEN CUTI (ADMIN)</div>

                <a href="{{ route('admin.dashboard') }}" class="nav-link-custom {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.verifikasi') }}" class="nav-link-custom {{ request()->routeIs('admin.verifikasi*') ? 'active' : '' }}">
                    <i class="bi bi-check2-square"></i>
                    <span class="flex-grow-1">Verifikasi & Approval</span>
                    @php
                        $pendingCount = \App\Models\LeaveRequest::where('status', 'Pending')->count();
                    @endphp
                    @if($pendingCount > 0)
                        <span class="badge bg-warning text-dark rounded-pill" style="font-size: 10px;">{{ $pendingCount }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.pegawai') }}" class="nav-link-custom {{ request()->routeIs('admin.pegawai*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i>
                    <span>Data Pegawai</span>
                </a>
            @endif

            @if($authUser->isSuperAdmin())
                <div class="menu-header mt-3">SISTEM & SUPER ADMIN</div>

                <a href="{{ route('superadmin.users') }}" class="nav-link-custom {{ request()->routeIs('superadmin.users*') ? 'active' : '' }}">
                    <i class="bi bi-person-gear"></i>
                    <span>Kelola Akun & Role</span>
                </a>

                <a href="{{ route('superadmin.laporan') }}" class="nav-link-custom {{ request()->routeIs('superadmin.laporan*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Laporan Cuti</span>
                </a>

                <a href="{{ route('superadmin.konfigurasi') }}" class="nav-link-custom {{ request()->routeIs('superadmin.konfigurasi*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i>
                    <span>Konfigurasi Kuota</span>
                </a>
            @endif
        </div>

    </aside>

    <!-- Main Wrapper -->
    <div id="main-wrapper">
        <!-- Top Header -->
        <header class="top-header">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-light d-lg-none" id="mobile-toggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="header-title-bar">
                    <h2>Bank Mandiri • Sistem Manajemen Cuti Pegawai</h2>
                    <div class="header-date">{{ $currentDateFormatted }}</div>
                </div>
            </div>

            <div class="header-actions">
                <!-- Role Badge -->
                @if($authUser->isSuperAdmin())
                    <span class="role-pill superadmin">Super Admin</span>
                @elseif($authUser->isAdmin1())
                    <span class="role-pill admin1">Admin Verifikator</span>
                @else
                    <span class="role-pill pegawai">Pegawai Bank</span>
                @endif

                <!-- User Profile Pill -->
                <div class="user-pill">
                    <div class="avatar-circle">
                        {{ $authUser->initials }}
                    </div>
                    <div class="user-meta d-none d-sm-block">
                        <div class="name">{{ $authUser->name }}</div>
                        <div class="nip">NIP {{ $authUser->nip ?? 'PG-'.$authUser->id }}</div>
                    </div>
                </div>

                <!-- Logout Form -->
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-2" title="Keluar">
                        <i class="bi bi-box-arrow-right fs-5"></i>
                    </button>
                </form>
            </div>
        </header>

        <!-- Main Body -->
        <main class="content-body">
            <!-- Flash Messages -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('import_errors') && count(session('import_errors')) > 0)
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <strong>Baris yang dilewati saat impor:</strong>
                    </div>
                    <ul class="small mb-0 ps-4">
                        @foreach(session('import_errors') as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                        <strong>Perhatian:</strong>
                    </div>
                    <ul class="mb-0 ps-4">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile sidebar toggle
        const toggleBtn = document.getElementById('mobile-toggle');
        const sidebar = document.getElementById('sidebar');
        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }
    </script>
    @stack('scripts')
</body>
</html>

