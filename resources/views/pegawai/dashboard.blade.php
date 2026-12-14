@extends('layouts.app')

@section('title', 'Dashboard Pegawai')

@section('content')
<!-- Header Greeting -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Selamat Datang, {{ $user->name }}</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">
            NIP: <strong>{{ $user->nip }}</strong> • Divisi: <strong>{{ $user->divisi }}</strong> • Posisi: <strong>{{ $user->jabatan }}</strong>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('kalender.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-calendar3"></i>
            <span>Buka Kalender</span>
        </a>
        <a href="{{ route('cuti.ajukan') }}" class="btn btn-bank-primary d-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Ajukan Cuti Baru</span>
        </a>
    </div>
</div>

<!-- Active Leave Alert if on leave today -->
@if($isOnLeaveToday)
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
        <i class="bi bi-cup-hot-fill fs-3 text-info"></i>
        <div>
            <h6 class="fw-bold mb-1">Status Cuti Aktif Hari Ini</h6>
            <div class="small">
                Anda sedang dalam jadwal cuti resmi (<strong>{{ $isOnLeaveToday->jenis_cuti }}</strong>: 
                {{ $isOnLeaveToday->tanggal_mulai->format('d M Y') }} s.d. {{ $isOnLeaveToday->tanggal_selesai->format('d M Y') }}).
                Handover tugas dipegang oleh: <strong>{{ $isOnLeaveToday->pengganti ?? 'Telah dikoordinasikan' }}</strong>.
            </div>
        </div>
    </div>
@endif

<!-- Quota & Overview Stats Cards -->
<div class="row g-3 mb-4">
    <!-- Sisa Cuti -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card success h-100">
            <div>
                <div class="stat-label">SISA KUOTA CUTI</div>
                <div class="stat-value text-success">{{ $user->sisa_cuti }} <span class="fs-6 text-muted fw-normal">hari</span></div>
                <div class="stat-sub">Dari kuota total {{ $user->kuota_cuti }} hari ({{ $currentYear }})</div>
            </div>
            <div class="stat-icon success">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>
    </div>

    <!-- Cuti Terpakai -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card primary h-100">
            <div>
                <div class="stat-label">CUTI TERPAKAI</div>
                <div class="stat-value">{{ $user->cuti_terpakai }} <span class="fs-6 text-muted fw-normal">hari</span></div>
                <div class="stat-sub">Tahun {{ $currentYear }}</div>
            </div>
            <div class="stat-icon primary">
                <i class="bi bi-calendar2-check"></i>
            </div>
        </div>
    </div>

    <!-- Menunggu Persetujuan (Pending) -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card warning h-100">
            <div>
                <div class="stat-label">MENUNGGU VERIFIKASI</div>
                <div class="stat-value text-warning">{{ $pendingPengajuan }}</div>
                <div class="stat-sub">Status Pending (mengunci tanggal)</div>
            </div>
            <div class="stat-icon warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>
    </div>

    <!-- Cuti Disetujui -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card danger h-100">
            <div>
                <div class="stat-label">TOTAL PENGAJUAN</div>
                <div class="stat-value">{{ $totalPengajuan }}</div>
                <div class="stat-sub">{{ $disetujuiPengajuan }} pengajuan disetujui</div>
            </div>
            <div class="stat-icon danger">
                <i class="bi bi-file-earmark-check"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Requests -->
    <div class="col-12 col-lg-8">
        <div class="card-bank">
            <div class="card-bank-header">
                <div>
                    <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Pengajuan Cuti Terkini Anda</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Daftar 5 permohonan cuti terakhir yang Anda ajukan.</p>
                </div>
                <a href="{{ route('cuti.riwayat') }}" class="btn btn-sm btn-outline-primary" style="font-size: 12px;">
                    Lihat Riwayat Lengkap <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table-bank">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Jenis Cuti</th>
                            <th>Rentang Tanggal</th>
                            <th>Hari</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRequests as $req)
                            <tr>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $req->request_code }}</span>
                                    <div class="small text-muted">{{ $req->created_at->format('d/m/Y') }}</div>
                                </td>
                                <td>{{ $req->jenis_cuti }}</td>
                                <td>
                                    <div>{{ $req->tanggal_mulai->format('d M') }} - {{ $req->tanggal_selesai->format('d M Y') }}</div>
                                </td>
                                <td><span class="fw-bold">{{ $req->jumlah_hari }}</span> hari</td>
                                <td>
                                    @if($req->status === 'Pending')
                                        <span class="badge-status badge-pending">Pending</span>
                                    @elseif($req->status === 'Disetujui')
                                        <span class="badge-status badge-disetujui">Disetujui</span>
                                    @elseif($req->status === 'Ditolak')
                                        <span class="badge-status badge-ditolak">Ditolak</span>
                                    @else
                                        <span class="badge-status badge-dibatalkan">{{ $req->status }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($req->status === 'Pending')
                                        <form action="{{ route('cuti.batal', $req->id) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan cuti ini?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;">
                                                Batalkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="bi bi-calendar-x fs-3 d-block mb-1"></i>
                                    Belum ada pengajuan cuti. Silakan klik tombol <strong>Ajukan Cuti Baru</strong> di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts & Guidelines Card -->
    <div class="col-12 col-lg-4">
        <div class="card-bank mb-4">
            <div class="card-bank-header">
                <h5 class="fw-bold mb-0" style="font-size: 15px; color: #0f172a;">Ketentuan Cuti Bank</h5>
            </div>
            <div class="card-bank-body">
                <div class="d-flex align-items-start gap-2 mb-3">
                    <i class="bi bi-calendar-check text-success fs-5 mt-1"></i>
                    <div>
                        <strong class="d-block text-dark" style="font-size: 13px;">Anti-Bentrok Otomatis</strong>
                        <p class="text-muted small mb-0">Tanggal yang sudah disetujui atau sedang diajukan rekan lain tidak dapat dipilih.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-2 mb-3">
                    <i class="bi bi-clock-history text-warning fs-5 mt-1"></i>
                    <div>
                        <strong class="d-block text-dark" style="font-size: 13px;">Penguncian Tanggal</strong>
                        <p class="text-muted small mb-0">Saat pengajuan Anda berstatus Pending, tanggal tersebut otomatis terkunci bagi pegawai lain.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-cloud-arrow-up text-primary fs-5 mt-1"></i>
                    <div>
                        <strong class="d-block text-dark" style="font-size: 13px;">Data Tersimpan Otomatis</strong>
                        <p class="text-muted small mb-0">Seluruh permohonan tercatat otomatis di database internal bank.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

