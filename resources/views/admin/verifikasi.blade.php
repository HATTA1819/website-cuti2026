@extends('layouts.app')

@section('title', 'Verifikasi & Approval Pengajuan Cuti')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Verifikasi & Approval Cuti</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">
            Periksa jadwal cuti pegawai, verifikasi anti-bentrok, setujui atau tolak permohonan resmi cuti.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('kalender.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-calendar3"></i>
            <span>Pantau Kalender</span>
        </a>
    </div>
</div>

<!-- Tabs & Search Card -->
<div class="card-bank mb-4">
    <div class="card-bank-body py-3">
        <div class="row g-3 align-items-center">
            <!-- Filter Tabs -->
            <div class="col-12 col-md-8">
                <ul class="nav nav-pills gap-1">
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $status === 'all' ? 'active bg-dark' : 'text-dark' }}" 
                           href="{{ route('admin.verifikasi', ['status' => 'all', 'search' => $search]) }}">
                            Semua <span class="badge bg-secondary ms-1">{{ $counts['all'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $status === 'Pending' ? 'active bg-warning text-dark fw-bold' : 'text-dark' }}" 
                           href="{{ route('admin.verifikasi', ['status' => 'Pending', 'search' => $search]) }}">
                            Perlu Verifikasi <span class="badge bg-dark ms-1">{{ $counts['Pending'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $status === 'Disetujui' ? 'active bg-success' : 'text-dark' }}" 
                           href="{{ route('admin.verifikasi', ['status' => 'Disetujui', 'search' => $search]) }}">
                            Disetujui <span class="badge bg-light text-dark border ms-1">{{ $counts['Disetujui'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $status === 'Ditolak' ? 'active bg-danger' : 'text-dark' }}" 
                           href="{{ route('admin.verifikasi', ['status' => 'Ditolak', 'search' => $search]) }}">
                            Ditolak <span class="badge bg-light text-dark border ms-1">{{ $counts['Ditolak'] }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Search Input -->
            <div class="col-12 col-md-4">
                <form action="{{ route('admin.verifikasi') }}" method="GET">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama, NIP, kode..." value="{{ $search }}">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Requests Table Card -->
<div class="card-bank mb-4">
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>Kode Pengajuan</th>
                    <th>Pegawai & Divisi</th>
                    <th>Jenis & Tanggal Cuti</th>
                    <th>Durasi</th>
                    <th>Alasan & Handover</th>
                    <th>Status</th>
                    <th class="text-end">Aksi Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    @php
                        // Check if this pending request has potential overlapping conflict with another pending request
                        $conflicts = collect();
                        if ($req->status === 'Pending') {
                            $conflicts = \App\Models\LeaveRequest::where('id', '!=', $req->id)
                                ->where('status', 'Pending')
                                ->where('tanggal_mulai', '<=', $req->tanggal_selesai->format('Y-m-d'))
                                ->where('tanggal_selesai', '>=', $req->tanggal_mulai->format('Y-m-d'))
                                ->get();
                        }
                    @endphp
                    <tr>
                        <td>
                            <span class="fw-bold text-dark">{{ $req->request_code }}</span>
                            <div class="small text-muted">{{ $req->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $req->nama_pegawai }}</div>
                            <div class="small text-muted">NIP: {{ $req->nip }}</div>
                            <div class="small text-muted">{{ $req->divisi }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border mb-1">{{ $req->jenis_cuti }}</span>
                            @if($req->jenis_absen_label)
                                <div class="small text-muted">{{ $req->jenis_absen_label }}</div>
                            @endif
                            <div class="fw-medium text-dark">{{ $req->tanggal_mulai->format('d M Y') }} s.d. {{ $req->tanggal_selesai->format('d M Y') }}</div>

                            @if($conflicts->isNotEmpty())
                                <div class="mt-1">
                                    <span class="badge bg-warning text-dark border-0 p-1" style="font-size: 10px;" 
                                          title="Bertabrakan dengan {{ $conflicts->count() }} pengajuan lain: {{ $conflicts->pluck('nama_pegawai')->implode(', ') }}">
                                        <i class="bi bi-exclamation-diamond-fill me-1"></i> Bentrok {{ $conflicts->count() }} Pengajuan Lain
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="fw-bold fs-6">{{ $req->jumlah_hari }}</span> hari kerja
                        </td>
                        <td>
                            <div class="small text-truncate" style="max-width: 220px;" title="{{ $req->alasan }}">
                                <strong>Alasan:</strong> {{ $req->alasan }}
                            </div>
                            @if($req->pengganti)
                                <div class="small text-muted text-truncate" style="max-width: 220px;" title="{{ $req->pengganti }}">
                                    <i class="bi bi-person-fill-check me-1"></i>Handover: {{ $req->pengganti }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($req->status === 'Pending')
                                <span class="badge-status badge-pending">Pending</span>
                            @elseif($req->status === 'Disetujui')
                                <span class="badge-status badge-disetujui">Disetujui</span>
                                <div class="small text-muted" style="font-size: 10.5px;">Oleh: {{ $req->disetujui_oleh }}</div>
                            @elseif($req->status === 'Ditolak')
                                <span class="badge-status badge-ditolak">Ditolak</span>
                                <div class="small text-muted text-truncate" style="max-width: 150px; font-size: 10.5px;" title="{{ $req->catatan_admin }}">
                                    {{ $req->catatan_admin }}
                                </div>
                            @else
                                <span class="badge-status badge-dibatalkan">{{ $req->status }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if($req->status === 'Pending')
                                    <!-- Approve Button (triggers modal) -->
                                    <button type="button" class="btn btn-sm btn-success py-1 px-2" style="font-size: 12px;"
                                            data-bs-toggle="modal" data-bs-target="#approveModal{{ $req->id }}">
                                        <i class="bi bi-check-lg"></i> Setujui
                                    </button>

                                    <!-- Reject Button (triggers modal) -->
                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 12px;"
                                            data-bs-toggle="modal" data-bs-target="#rejectModal{{ $req->id }}">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
                                @endif

                                <!-- Detail Modal Button -->
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2" style="font-size: 12px;"
                                        data-bs-toggle="modal" data-bs-target="#detailModal{{ $req->id }}" title="Lihat Detail">
                                    <i class="bi bi-info-circle"></i>
                                </button>
                            </div>

                            <!-- Modal Setujui -->
                            @if($req->status === 'Pending')
                                <div class="modal fade text-start" id="approveModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('admin.verifikasi.setujui', $req->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold text-success">
                                                        <i class="bi bi-check-circle-fill me-1"></i> Konfirmasi Persetujuan Cuti
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <div class="p-3 bg-light rounded-3 small">
                                                            <div><strong>Pegawai:</strong> {{ $req->nama_pegawai }} (NIP: {{ $req->nip }})</div>
                                                            <div><strong>Jenis:</strong> {{ $req->jenis_cuti }}@if($req->jenis_absen_label) — {{ $req->jenis_absen_label }}@endif</div>
                                                            <div><strong>Rentang:</strong> {{ $req->tanggal_mulai->format('d M Y') }} s.d. {{ $req->tanggal_selesai->format('d M Y') }} ({{ $req->jumlah_hari }} hari)</div>
                                                        </div>
                                                    </div>

                                                    @if($conflicts->isNotEmpty())
                                                        <div class="alert alert-warning border-0 small mb-3">
                                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                            <strong>Perhatian Anti-Bentrok:</strong>
                                                            Terdapat {{ $conflicts->count() }} pengajuan pending lain yang bertabrakan tanggalnya ({{ $conflicts->pluck('nama_pegawai')->implode(', ') }}). 
                                                            Menyetujui pengajuan ini akan <strong>otomatis menolak</strong> pengajuan yang bertabrakan tersebut sesuai aturan bank.
                                                        </div>
                                                    @endif

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Catatan Admin (Opsional)</label>
                                                        <textarea name="catatan_admin" class="form-control form-control-sm" rows="2" 
                                                                  placeholder="Disetujui. Tugas operasional telah dialihkan dengan baik.">Disetujui.</textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check-lg me-1"></i> Ya, Setujui Pengajuan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Tolak -->
                                <div class="modal fade text-start" id="rejectModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('admin.verifikasi.tolak', $req->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold text-danger">
                                                        <i class="bi bi-x-circle-fill me-1"></i> Konfirmasi Penolakan Cuti
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="small text-muted mb-3">
                                                        Anda akan menolak pengajuan <strong>{{ $req->request_code }}</strong> milik <strong>{{ $req->nama_pegawai }}</strong>.
                                                    </p>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                                                        <textarea name="catatan_admin" class="form-control form-control-sm" rows="3" 
                                                                  placeholder="Contoh: Jadwal operasional cabang padat pada tanggal tersebut, mohon ajukan di minggu berikutnya." required></textarea>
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
                            @endif

                            <!-- Detail & Audit Modal -->
                            <div class="modal fade text-start" id="detailModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Detail Pengajuan: {{ $req->request_code }}</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <span class="text-muted small d-block">Nama Pegawai</span>
                                                    <strong class="text-dark">{{ $req->nama_pegawai }}</strong>
                                                    <div class="small text-muted">NIP: {{ $req->nip }}</div>
                                                </div>
                                                <div class="col-6">
                                                    <span class="text-muted small d-block">Divisi</span>
                                                    <strong class="text-dark">{{ $req->divisi }}</strong>
                                                </div>
                                                <div class="col-6 mt-2">
                                                    <span class="text-muted small d-block">Jenis</span>
                                                    <strong class="text-dark">{{ $req->jenis_cuti }}</strong>
                                                    @if($req->jenis_absen_label)
                                                        <div class="small text-muted">{{ $req->jenis_absen_label }}</div>
                                                    @endif
                                                </div>
                                                <div class="col-6 mt-2">
                                                    <span class="text-muted small d-block">Durasi</span>
                                                    <strong class="text-dark">{{ $req->jumlah_hari }} Hari Kerja</strong>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <span class="text-muted small d-block">Rentang Tanggal</span>
                                                    <strong class="text-dark">{{ $req->tanggal_mulai->format('d F Y') }} s.d. {{ $req->tanggal_selesai->format('d F Y') }}</strong>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <span class="text-muted small d-block">Alasan Cuti</span>
                                                    <div class="small bg-light p-2 rounded text-dark">{{ $req->alasan }}</div>
                                                </div>
                                                @if($req->formulir('alamat_cuti'))
                                                    <div class="col-12 mt-2">
                                                        <span class="text-muted small d-block">Alamat Lengkap &amp; Telepon Selama Cuti</span>
                                                        <div class="small bg-light p-2 rounded text-dark">{{ $req->formulir('alamat_cuti') }}</div>
                                                    </div>
                                                @endif
                                                @if($req->pengganti)
                                                    <div class="col-12 mt-2">
                                                        <span class="text-muted small d-block">Pegawai Pengganti (Handover)</span>
                                                        <span class="small text-dark">{{ $req->pengganti }}</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <h6 class="fw-bold small border-top pt-3 mb-2">Riwayat Audit (Leave History)</h6>
                                            <div class="timeline ps-2 border-start border-2 ms-2">
                                                @forelse($req->histories as $hist)
                                                    <div class="mb-2 ps-3 position-relative">
                                                        <span class="badge bg-secondary position-absolute start-0 translate-middle-x" style="width: 8px; height: 8px; border-radius: 50%; top: 6px; padding: 0;"></span>
                                                        <div class="small fw-semibold text-dark">{{ $hist->aksi }} ({{ $hist->status_baru }})</div>
                                                        <div class="small text-muted">{{ $hist->diubah_oleh }} • {{ $hist->created_at->format('d/m/Y H:i') }}</div>
                                                        @if($hist->catatan)
                                                            <div class="small text-muted fst-italic">{{ $hist->catatan }}</div>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <div class="small text-muted">Belum ada catatan riwayat.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                            Tidak ada pengajuan cuti yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
        <div class="card-bank-footer p-3 border-top">
            {{ $requests->links() }}
        </div>
    @endif
</div>
@endsection

