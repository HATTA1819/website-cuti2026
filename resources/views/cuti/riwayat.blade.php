@extends('layouts.app')

@section('title', 'Riwayat Cuti Pribadi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Riwayat Pengajuan Cuti</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">Pantau riwayat lengkap dan status verifikasi permohonan cuti Anda.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('kalender.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-calendar3"></i>
            <span>Lihat Kalender</span>
        </a>
        <a href="{{ route('cuti.ajukan') }}" class="btn btn-bank-primary d-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Ajukan Cuti Baru</span>
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="card-bank mb-4">
    <div class="card-bank-body py-3">
        <form action="{{ route('cuti.riwayat') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-auto">
                <span class="text-muted small fw-semibold">Filter Status:</span>
            </div>
            <div class="col-12 col-md-auto">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('cuti.riwayat', ['year' => request('year')]) }}" 
                       class="btn {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">Semua</a>
                    <a href="{{ route('cuti.riwayat', ['status' => 'Pending', 'year' => request('year')]) }}" 
                       class="btn {{ request('status') === 'Pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">Pending</a>
                    <a href="{{ route('cuti.riwayat', ['status' => 'Disetujui', 'year' => request('year')]) }}" 
                       class="btn {{ request('status') === 'Disetujui' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Disetujui</a>
                    <a href="{{ route('cuti.riwayat', ['status' => 'Ditolak', 'year' => request('year')]) }}" 
                       class="btn {{ request('status') === 'Ditolak' ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}">Ditolak</a>
                    <a href="{{ route('cuti.riwayat', ['status' => 'Dibatalkan', 'year' => request('year')]) }}" 
                       class="btn {{ request('status') === 'Dibatalkan' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">Dibatalkan</a>
                </div>
            </div>

            <div class="col-12 col-md-auto ms-md-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-calendar-event"></i></span>
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Tahun</option>
                        @for($y = $currentYear + 1; $y >= $currentYear - 2; $y--)
                            <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Table Card -->
<div class="card-bank mb-4">
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>Kode & Tanggal</th>
                    <th>Jenis Cuti</th>
                    <th>Rentang Tanggal Cuti</th>
                    <th>Hari Kerja</th>
                    <th>Handover / Alasan</th>
                    <th>Status</th>
                    <th>Catatan Verifikasi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr>
                        <td>
                            <span class="fw-semibold text-dark">{{ $req->request_code }}</span>
                            <div class="small text-muted">{{ $req->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $req->jenis_cuti }}</span>
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $req->tanggal_mulai->format('d M Y') }} s.d. {{ $req->tanggal_selesai->format('d M Y') }}</div>
                        </td>
                        <td>
                            <span class="fw-bold text-dark">{{ $req->jumlah_hari }}</span> hari
                        </td>
                        <td>
                            <div class="small text-truncate" style="max-width: 200px;" title="{{ $req->alasan }}">
                                <strong>Alasan:</strong> {{ $req->alasan }}
                            </div>
                            @if($req->pengganti)
                                <div class="small text-muted text-truncate" style="max-width: 200px;" title="{{ $req->pengganti }}">
                                    <i class="bi bi-person-fill-check me-1"></i>{{ $req->pengganti }}
                                </div>
                            @endif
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
                        <td>
                            @if($req->catatan_admin)
                                <div class="small text-muted" style="max-width: 180px;">
                                    <i class="bi bi-chat-left-quote me-1"></i> {{ $req->catatan_admin }}
                                </div>
                                <div class="small text-muted" style="font-size: 10.5px;">Oleh: {{ $req->disetujui_oleh }}</div>
                            @elseif($req->status === 'Pending')
                                <span class="small text-warning"><i class="bi bi-hourglass me-1"></i> Menunggu review</span>
                            @else
                                <span class="small text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <!-- Details Modal Trigger -->
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2" style="font-size: 11.5px;"
                                        data-bs-toggle="modal" data-bs-target="#detailModal{{ $req->id }}">
                                    <i class="bi bi-eye"></i> Detail
                                </button>

                                @if($req->status === 'Pending')
                                    <form action="{{ route('cuti.batal', $req->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan cuti ini?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px;">
                                            <i class="bi bi-trash"></i> Batal
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <!-- Detail & History Modal -->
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
                                                    <span class="text-muted small d-block">Jenis Cuti</span>
                                                    <strong class="text-dark">{{ $req->jenis_cuti }}</strong>
                                                </div>
                                                <div class="col-6">
                                                    <span class="text-muted small d-block">Durasi</span>
                                                    <strong class="text-dark">{{ $req->jumlah_hari }} Hari Kerja</strong>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <span class="text-muted small d-block">Rentang Tanggal</span>
                                                    <strong class="text-dark">{{ $req->tanggal_mulai->format('d F Y') }} s.d. {{ $req->tanggal_selesai->format('d F Y') }}</strong>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <span class="text-muted small d-block">Alasan Cuti</span>
                                                    <p class="text-dark mb-0 small bg-light p-2 rounded">{{ $req->alasan }}</p>
                                                </div>
                                                @if($req->pengganti)
                                                    <div class="col-12 mt-2">
                                                        <span class="text-muted small d-block">Handover / Pengganti</span>
                                                        <span class="text-dark small">{{ $req->pengganti }}</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <h6 class="fw-bold small border-top pt-3 mb-2">Riwayat Status (Audit Trail)</h6>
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
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                            Tidak ada data pengajuan cuti yang sesuai dengan filter.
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

