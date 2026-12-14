@extends('layouts.portal')

@section('title', 'Beranda Pegawai')

@php
    $kuota = max((int) $user->kuota_cuti, 0);
    $sisa = (int) $user->sisa_cuti;
    $terpakai = (int) $cutiTerpakai;
    $persenTerpakai = $kuota > 0 ? min(100, round($terpakai / $kuota * 100)) : 0;
    $namaDepan = \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name;
@endphp

@push('styles')
<style>
    /* ===== Hero: sapaan + kuota ===== */
    .home-hero {
        background: linear-gradient(140deg, #0b192c 0%, #1e3a8a 100%);
        color: #fff;
        border-radius: 20px;
        padding: 18px 18px 16px;
        margin-bottom: 14px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 6px 18px rgba(11, 25, 44, 0.18);
    }

    .home-hero::after {
        content: '';
        position: absolute;
        width: 200px;
        height: 200px;
        background: radial-gradient(circle, rgba(245, 158, 11, 0.22) 0%, rgba(255, 255, 255, 0) 70%);
        top: -60px;
        right: -50px;
        pointer-events: none;
    }

    .home-hero > * { position: relative; z-index: 1; }

    .hero-date {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.7);
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 4px;
    }

    .hero-greeting {
        font-size: 20px;
        font-weight: 800;
        margin: 0;
        line-height: 1.25;
    }

    .hero-meta {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.7);
        margin-top: 2px;
    }

    .quota-box {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 16px;
        padding: 14px;
        margin-top: 16px;
    }

    .quota-label {
        font-size: 12px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.75);
    }

    .quota-value {
        font-size: 34px;
        font-weight: 800;
        line-height: 1;
        color: #fff;
    }

    .quota-value small {
        font-size: 14px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.75);
    }

    .quota-bar {
        height: 8px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 99px;
        overflow: hidden;
        margin: 12px 0 8px;
    }

    .quota-bar > span {
        display: block;
        height: 100%;
        background: #f59e0b;
        border-radius: 99px;
    }

    .quota-foot {
        display: flex;
        justify-content: space-between;
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.75);
    }

    .quota-foot strong { color: #fff; }

    .btn-hero-cta {
        margin-top: 14px;
        width: 100%;
        background: #f59e0b;
        color: #0b192c;
        font-weight: 700;
        font-size: 15px;
        border: none;
        border-radius: 14px;
        padding: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-hero-cta:hover,
    .btn-hero-cta:active { background: #fbbf24; color: #0b192c; }

    /* ===== Section ===== */
    .section-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .section-link {
        font-size: 12.5px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
        padding: 6px 0;
    }

    /* ===== Status pengajuan (3 kolom rata) ===== */
    .status-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .status-tile {
        background: #fff;
        border: 1px solid var(--portal-border);
        border-radius: 14px;
        padding: 12px 8px;
        text-align: center;
        text-decoration: none;
        color: inherit;
        display: block;
    }

    .status-tile:active { background: #f8fafc; }

    .status-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        margin-bottom: 6px;
    }

    .status-num {
        font-size: 22px;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
    }

    .status-lbl {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
    }

    .tone-pending  { background: #fef3c7; color: #b45309; }
    .tone-approved { background: #d1fae5; color: #047857; }
    .tone-rejected { background: #fee2e2; color: #b91c1c; }
    .tone-muted    { background: #f1f5f9; color: #64748b; }

    /* ===== Notice pending ===== */
    .pending-notice {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        border-radius: 14px;
        padding: 10px 12px;
        font-size: 12.5px;
        margin-bottom: 14px;
        text-decoration: none;
    }

    .pending-notice i.bi-chevron-right { margin-left: auto; }

    /* ===== Daftar pengajuan terbaru ===== */
    .request-list {
        background: #fff;
        border: 1px solid var(--portal-border);
        border-radius: 16px;
        overflow: hidden;
    }

    .request-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        text-decoration: none;
        color: inherit;
        border-bottom: 1px solid #f1f5f9;
    }

    .request-item:last-child { border-bottom: none; }
    .request-item:active { background: #f8fafc; }

    .request-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .request-body { flex: 1; min-width: 0; }

    .request-type {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .request-date {
        font-size: 12px;
        color: #64748b;
    }

    .request-side {
        text-align: right;
        flex-shrink: 0;
    }

    .request-days {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }

    .empty-state {
        text-align: center;
        padding: 28px 16px;
        color: #64748b;
    }

    .empty-state i {
        font-size: 32px;
        color: #cbd5e1;
        display: block;
        margin-bottom: 6px;
    }
</style>
@endpush

@section('content')
<div class="mx-auto" style="max-width: 640px;">

    {{-- 1. Sapaan + Sisa Kuota (informasi paling penting) --}}
    <section class="home-hero">
        <div class="hero-date">
            <i class="bi bi-calendar2-day"></i> {{ $todayFormatted }}
        </div>
        <h1 class="hero-greeting">Halo, {{ $namaDepan }} 👋</h1>
        <div class="hero-meta">{{ $user->nip }} · {{ $user->divisi }}</div>

        <div class="quota-box">
            <div class="quota-label">Sisa cuti tahunan {{ $currentYear }}</div>
            <div class="quota-value mt-1">{{ $sisa }} <small>hari</small></div>

            <div class="quota-bar" role="progressbar" aria-valuenow="{{ $persenTerpakai }}" aria-valuemin="0" aria-valuemax="100" aria-label="Cuti terpakai">
                <span style="width: {{ $persenTerpakai }}%;"></span>
            </div>

            <div class="quota-foot">
                <span>Terpakai <strong>{{ $terpakai }} hari</strong></span>
                <span>Total kuota <strong>{{ $kuota }} hari</strong></span>
            </div>
        </div>

        <a href="{{ route('portal.cuti.ajukan') }}" class="btn-hero-cta">
            <i class="bi bi-plus-circle-fill"></i> Ajukan Cuti
        </a>
    </section>

    {{-- 2. Pengingat jika ada pengajuan yang masih menunggu --}}
    @if($pendingCount > 0)
        <a href="{{ route('portal.cuti.riwayat') }}" class="pending-notice">
            <i class="bi bi-hourglass-split fs-5"></i>
            <span><strong>{{ $pendingCount }} pengajuan</strong> sedang menunggu persetujuan atasan.</span>
            <i class="bi bi-chevron-right"></i>
        </a>
    @endif

    {{-- 3. Ringkasan status pengajuan --}}
    <section class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="section-title">Status Pengajuan {{ $currentYear }}</h2>
        </div>

        <div class="status-grid">
            <a href="{{ route('portal.cuti.riwayat') }}" class="status-tile">
                <div class="status-icon tone-pending"><i class="bi bi-hourglass-split"></i></div>
                <div class="status-num">{{ $pendingCount }}</div>
                <div class="status-lbl">Menunggu</div>
            </a>
            <a href="{{ route('portal.cuti.riwayat') }}" class="status-tile">
                <div class="status-icon tone-approved"><i class="bi bi-check-lg"></i></div>
                <div class="status-num">{{ $approvedCount }}</div>
                <div class="status-lbl">Disetujui</div>
            </a>
            <a href="{{ route('portal.cuti.riwayat') }}" class="status-tile">
                <div class="status-icon tone-rejected"><i class="bi bi-x-lg"></i></div>
                <div class="status-num">{{ $rejectedCount }}</div>
                <div class="status-lbl">Ditolak</div>
            </a>
        </div>
    </section>

    {{-- 4. Pengajuan terbaru --}}
    <section class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="section-title">Pengajuan Terbaru</h2>
            @if($recentRequests->isNotEmpty())
                <a href="{{ route('portal.cuti.riwayat') }}" class="section-link">
                    Lihat semua <i class="bi bi-chevron-right"></i>
                </a>
            @endif
        </div>

        <div class="request-list">
            @forelse($recentRequests as $req)
                @php
                    [$tone, $icon, $badgeClass, $badgeLabel] = match ($req->status) {
                        'Pending'   => ['tone-pending',  'bi-hourglass-split', 'pending',    'Menunggu'],
                        'Disetujui' => ['tone-approved', 'bi-check-lg',        'disetujui',  'Disetujui'],
                        'Ditolak'   => ['tone-rejected', 'bi-x-lg',            'ditolak',    'Ditolak'],
                        default     => ['tone-muted',    'bi-dash-lg',         'dibatalkan', $req->status],
                    };
                    $sameDay = $req->tanggal_mulai->isSameDay($req->tanggal_selesai);
                @endphp

                <a href="{{ route('portal.cuti.riwayat') }}" class="request-item">
                    <div class="request-icon {{ $tone }}">
                        <i class="bi {{ $icon }}"></i>
                    </div>

                    <div class="request-body">
                        <div class="request-type">{{ $req->jenis_absen ?? $req->jenis_cuti }}</div>
                        <div class="request-date">
                            @if($sameDay)
                                {{ $req->tanggal_mulai->translatedFormat('d M Y') }}
                            @else
                                {{ $req->tanggal_mulai->translatedFormat('d M') }} – {{ $req->tanggal_selesai->translatedFormat('d M Y') }}
                            @endif
                        </div>
                    </div>

                    <div class="request-side">
                        <span class="portal-badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        <div class="request-days">{{ $req->jumlah_hari }} hari</div>
                    </div>
                </a>
            @empty
                <div class="empty-state">
                    <i class="bi bi-calendar-check"></i>
                    <div class="fw-semibold text-dark" style="font-size: 13.5px;">Belum ada pengajuan cuti</div>
                    <div style="font-size: 12px;">Pengajuan yang Anda buat akan muncul di sini.</div>
                </div>
            @endforelse
        </div>
    </section>

</div>
@endsection
