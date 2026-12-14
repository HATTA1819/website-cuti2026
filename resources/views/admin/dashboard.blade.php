@extends('layouts.app')

@section('title', 'Dashboard Admin Verifikator')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Dashboard Admin Verifikator</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">Pantau seluruh pengajuan cuti pegawai tahun {{ $currentYear }}.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.verifikasi') }}" class="btn btn-bank-primary d-flex align-items-center gap-2">
            <i class="bi bi-check2-square"></i>
            <span>Verifikasi Pengajuan ({{ $perluVerifikasi }})</span>
        </a>
    </div>
</div>

<!-- 4 Stat Cards matching Image 2 -->
<div class="row g-3 mb-4">
    <!-- Stat 1: Total Pengajuan -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card primary h-100">
            <div>
                <div class="stat-label">TOTAL PENGAJUAN</div>
                <div class="stat-value">{{ $totalPengajuan }}</div>
                <div class="stat-sub">Tahun {{ $currentYear }}</div>
            </div>
            <div class="stat-icon primary">
                <i class="bi bi-file-earmark-text"></i>
            </div>
        </div>
    </div>

    <!-- Stat 2: Perlu Verifikasi -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card warning h-100">
            <div>
                <div class="stat-label">PERLU VERIFIKASI</div>
                <div class="stat-value">{{ $perluVerifikasi }}</div>
                <div class="stat-sub">Status Pending</div>
            </div>
            <div class="stat-icon warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>
    </div>

    <!-- Stat 3: Pegawai Cuti Hari Ini -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card success h-100">
            <div>
                <div class="stat-label">PEGAWAI CUTI HARI INI</div>
                <div class="stat-value">{{ $pegawaiCutiHariIni }}</div>
                <div class="stat-sub">Cuti disetujui berjalan</div>
            </div>
            <div class="stat-icon success">
                <i class="bi bi-people"></i>
            </div>
        </div>
    </div>

    <!-- Stat 4: Hari Cuti Disetujui -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card danger h-100">
            <div>
                <div class="stat-label">HARI CUTI DISETUJUI</div>
                <div class="stat-value">{{ $hariCutiDisetujui }}</div>
                <div class="stat-sub">Akumulasi hari kerja</div>
            </div>
            <div class="stat-icon danger">
                <i class="bi bi-send-check"></i>
            </div>
        </div>
    </div>
</div>

<!-- Chart: Rekap Cuti Bulanan -->
<div class="card-bank mb-4">
    <div class="card-bank-header">
        <div>
            <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Rekap Cuti Bulanan</h5>
            <p class="text-muted mb-0" style="font-size: 12.5px;">Hari kerja cuti yang disetujui per bulan.</p>
        </div>
        <div>
            <span class="badge bg-light text-secondary border px-2 py-1">Tahun {{ $currentYear }}</span>
        </div>
    </div>
    <div class="card-bank-body">
        <div style="height: 240px; position: relative;">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>
</div>

<!-- Pengajuan Terbaru Table -->
<div class="card-bank mb-4">
    <div class="card-bank-header">
        <div>
            <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Pengajuan Terbaru</h5>
            <p class="text-muted mb-0" style="font-size: 12.5px;">Enam pengajuan terakhir dari seluruh pegawai.</p>
        </div>
        <a href="{{ route('admin.verifikasi') }}" class="btn btn-sm btn-outline-primary" style="font-size: 12px;">
            Lihat Semua <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pegawai</th>
                    <th>Jenis Cuti</th>
                    <th>Rentang Tanggal</th>
                    <th>Hari Kerja</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentRequests as $req)
                    <tr>
                        <td>
                            <span class="fw-semibold text-dark">{{ $req->request_code }}</span>
                            <div class="small text-muted">{{ $req->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $req->nama_pegawai }}</div>
                            <div class="small text-muted">NIP: {{ $req->nip }} • {{ $req->divisi }}</div>
                        </td>
                        <td>{{ $req->jenis_cuti }}</td>
                        <td>
                            <div>{{ $req->tanggal_mulai->format('d M Y') }} s.d. {{ $req->tanggal_selesai->format('d M Y') }}</div>
                        </td>
                        <td>
                            <span class="fw-bold text-dark">{{ $req->jumlah_hari }}</span> hari
                        </td>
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
                                <div class="d-inline-flex gap-1">
                                    <form action="{{ route('admin.verifikasi.setujui', $req->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Setujui pengajuan cuti ini? Sistem akan otomatis menolak pengajuan pending lain yang bentrok.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2" style="font-size: 11.5px;" title="Setujui">
                                            <i class="bi bi-check-lg"></i> Setujui
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px;"
                                            data-bs-toggle="modal" data-bs-target="#rejectModal{{ $req->id }}">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
                                </div>

                                <!-- Reject Modal -->
                                <div class="modal fade text-start" id="rejectModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('admin.verifikasi.tolak', $req->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Tolak Pengajuan Cuti</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="small text-muted mb-3">
                                                        Pengajuan <strong>{{ $req->request_code }}</strong> oleh <strong>{{ $req->nama_pegawai }}</strong> 
                                                        ({{ $req->tanggal_mulai->format('d/m/Y') }} - {{ $req->tanggal_selesai->format('d/m/Y') }}).
                                                    </p>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                                                        <textarea name="catatan_admin" class="form-control form-control-sm" rows="3" 
                                                                  placeholder="Tuliskan alasan penolakan..." required></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-danger">Tolak Pengajuan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="small text-muted">{{ $req->disetujui_oleh ? 'Oleh: '.$req->disetujui_oleh : '-' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                            Belum ada data pengajuan cuti.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Conflict Policy Banner matching Image 2 -->
<div class="p-3 rounded-3 d-flex align-items-center gap-2" style="background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px;">
    <i class="bi bi-shield-check fs-5 text-success"></i>
    <div>
        <strong>Kebijakan Anti-Bentrok Sistem Bank:</strong> Menyetujui satu pengajuan akan otomatis menolak pengajuan pending lain yang bertabrakan tanggalnya.
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('monthlyChart').getContext('2d');
        const labels = @json($monthLabels);
        const dataValues = @json($monthlyRecap);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Hari Cuti Disetujui',
                    data: dataValues,
                    backgroundColor: 'rgba(11, 25, 44, 0.85)',
                    hoverBackgroundColor: '#f59e0b',
                    borderRadius: 6,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + ' hari kerja disetujui';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                        },
                        grid: {
                            color: '#f1f5f9'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush

