@extends('layouts.app')

@section('title', 'Laporan Cuti Pegawai')

@push('styles')
<style>
    @page {
        size: A4 landscape;
        margin: 10mm;
    }
    @media print {
        #sidebar, .top-header, .filter-card, .btn-print-group, .pagination {
            display: none !important;
        }
        #main-wrapper {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .content-body {
            padding: 0 !important;
        }
        .print-header {
            display: block !important;
            margin-bottom: 16px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .card-bank {
            border: none !important;
            box-shadow: none !important;
        }
        .table-responsive {
            overflow: visible !important;
        }
        .table-bank {
            width: 100% !important;
            table-layout: fixed;
        }
        .table-bank th,
        .table-bank td {
            font-size: 9px !important;
            padding: 6px 5px !important;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .table-bank .text-truncate {
            white-space: normal !important;
            max-width: none !important;
            overflow: visible !important;
        }
    }
    .print-header {
        display: none;
    }
</style>
@endpush

@section('content')
<!-- Printable Bank Letterhead Header -->
<div class="print-header">
    <div class="d-flex align-items-center justify-content-between">
        <div>
            <h3 class="fw-bold mb-0">BANK MANDIRI</h3>
            <div class="small">DIVISI HUMAN CAPITAL & OPERASIONAL CABANG</div>
            <div class="small text-muted">Laporan Rekapitulasi Pengajuan Cuti Pegawai</div>
        </div>
        <div class="text-end small">
            <div>Dicetak: {{ date('d/m/Y H:i') }}</div>
            <div>Oleh: {{ Auth::user()->name }} ({{ Auth::user()->nip }})</div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 btn-print-group">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Laporan Rekapitulasi Cuti</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">
            Laporan lengkap jadwal dan permohonan cuti pegawai dengan filter kustom dan ekspor data resmi.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('superadmin.laporan.pdf', array_merge(request()->query(), ['download' => 1])) }}" class="btn btn-danger d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-pdf"></i>
            <span>Unduh PDF</span>
        </a>

        <a href="{{ route('superadmin.laporan.csv', request()->query()) }}" class="btn btn-success d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-excel"></i>
            <span>Export CSV Bank</span>
        </a>

        @if($sheetsConfigured && $sheetsUrl)
            <a href="{{ $sheetsUrl }}" target="_blank" class="btn btn-outline-primary d-flex align-items-center gap-2">
                <i class="bi bi-box-arrow-up-right"></i>
                <span>Buka Google Sheets</span>
            </a>
        @endif
    </div>
</div>

<!-- Metric Summary Cards -->
<div class="row g-3 mb-4 btn-print-group">
    <div class="col-12 col-md-4">
        <div class="stat-card primary">
            <div>
                <div class="stat-label">TOTAL PERMOHONAN</div>
                <div class="stat-value">{{ $totalPengajuan }}</div>
                <div class="stat-sub">Sesuai filter terpilih</div>
            </div>
            <div class="stat-icon primary"><i class="bi bi-file-earmark-text"></i></div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="stat-card success">
            <div>
                <div class="stat-label">HARI CUTI DISETUJUI</div>
                <div class="stat-value text-success">{{ $totalHariDisetujui }} <span class="fs-6 text-muted fw-normal">hari</span></div>
                <div class="stat-sub">Akumulasi hari kerja disetujui</div>
            </div>
            <div class="stat-icon success"><i class="bi bi-calendar2-check"></i></div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="stat-card danger">
            <div>
                <div class="stat-label">PEGAWAI CUTI</div>
                <div class="stat-value">{{ $totalPegawaiCuti }} <span class="fs-6 text-muted fw-normal">orang</span></div>
                <div class="stat-sub">Pegawai dengan cuti disetujui</div>
            </div>
            <div class="stat-icon danger"><i class="bi bi-people"></i></div>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card-bank mb-4 filter-card">
    <div class="card-bank-header py-3">
        <h6 class="fw-bold mb-0" style="font-size: 14px;"><i class="bi bi-funnel me-1"></i> Filter Laporan</h6>
    </div>
    <div class="card-bank-body py-3">
        <form action="{{ route('superadmin.laporan') }}" method="GET" class="row g-2">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-muted">Tanggal Mulai (Dari)</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-muted">Tanggal Selesai (Sampai)</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-muted">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all">Semua Status</option>
                    <option value="Pending" {{ $status === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Disetujui" {{ $status === 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="Ditolak" {{ $status === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                    <option value="Dibatalkan" {{ $status === 'Dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-muted">Divisi</label>
                <select name="divisi" class="form-select form-select-sm">
                    <option value="all">Semua Divisi</option>
                    @foreach($divisiList as $div)
                        <option value="{{ $div }}" {{ $divisi === $div ? 'selected' : '' }}>{{ $div }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex align-items-end gap-1">
                <button type="submit" class="btn btn-sm btn-dark w-100">
                    <i class="bi bi-filter"></i> Terapkan
                </button>
                <a href="{{ route('superadmin.laporan') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Report Table Card -->
<div class="card-bank mb-4">
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>NIP & Pegawai</th>
                    <th>Divisi</th>
                    <th>Jenis Cuti</th>
                    <th>Rentang Tanggal</th>
                    <th>Hari</th>
                    <th>Handover</th>
                    <th>Status</th>
                    <th>Diputuskan Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $item)
                    <tr>
                        <td>
                            <span class="fw-bold text-dark">{{ $item->request_code }}</span>
                            <div class="small text-muted">{{ $item->created_at->format('d/m/Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $item->nama_pegawai }}</div>
                            <div class="small text-muted">NIP: {{ $item->nip }}</div>
                        </td>
                        <td>{{ $item->divisi }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $item->jenis_cuti }}</span></td>
                        <td>
                            <div>{{ $item->tanggal_mulai->format('d/m/Y') }} - {{ $item->tanggal_selesai->format('d/m/Y') }}</div>
                        </td>
                        <td><span class="fw-bold">{{ $item->jumlah_hari }}</span> hari</td>
                        <td><span class="small text-muted">{{ $item->pengganti ?? '-' }}</span></td>
                        <td>
                            @if($item->status === 'Pending')
                                <span class="badge-status badge-pending">Pending</span>
                            @elseif($item->status === 'Disetujui')
                                <span class="badge-status badge-disetujui">Disetujui</span>
                            @elseif($item->status === 'Ditolak')
                                <span class="badge-status badge-ditolak">Ditolak</span>
                            @else
                                <span class="badge-status badge-dibatalkan">{{ $item->status }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-dark">{{ $item->disetujui_oleh ?? '-' }}</div>
                            @if($item->catatan_admin)
                                <div class="small text-muted text-truncate" style="max-width: 140px;" title="{{ $item->catatan_admin }}">
                                    {{ $item->catatan_admin }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                            Tidak ada data cuti dalam filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reports->hasPages())
        <div class="card-bank-footer p-3 border-top pagination">
            {{ $reports->links() }}
        </div>
    @endif
</div>
@endsection

