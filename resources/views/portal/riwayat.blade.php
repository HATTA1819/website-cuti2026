@extends('layouts.portal')

@section('title', 'Riwayat Cuti Pegawai')

@push('styles')
<style>
    .filter-pill {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
        color: #475569;
        background: #ffffff;
        border: 1px solid var(--portal-border);
        transition: all 0.2s ease;
        display: inline-block;
    }

    .filter-pill.active {
        background-color: var(--portal-navy);
        color: #ffffff;
        border-color: var(--portal-navy);
    }

    .leave-card-item {
        background-color: #ffffff;
        border: 1px solid var(--portal-border);
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 12px;
        transition: transform 0.15s ease;
    }

    .leave-card-item:hover {
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
<div class="mb-3">
    <h3 class="fw-bold mb-0" style="font-size: 20px; color: #0f172a;">Riwayat Pengajuan Cuti</h3>
    <p class="text-muted mb-0" style="font-size: 12px;">Daftar dan status permohonan cuti resmi Anda.</p>
</div>

<!-- Status Filters -->
<div class="d-flex flex-wrap gap-1 mb-3">
    <a href="{{ route('portal.cuti.riwayat') }}" class="filter-pill {{ !request('status') ? 'active' : '' }}">
        Semua
    </a>
    <a href="{{ route('portal.cuti.riwayat', ['status' => 'Pending']) }}" class="filter-pill {{ request('status') === 'Pending' ? 'active' : '' }}">
        Pending
    </a>
    <a href="{{ route('portal.cuti.riwayat', ['status' => 'Disetujui']) }}" class="filter-pill {{ request('status') === 'Disetujui' ? 'active' : '' }}">
        Disetujui
    </a>
    <a href="{{ route('portal.cuti.riwayat', ['status' => 'Ditolak']) }}" class="filter-pill {{ request('status') === 'Ditolak' ? 'active' : '' }}">
        Ditolak
    </a>
</div>

@if(session('formulir_id'))
    <div class="d-flex align-items-center gap-3 p-3 mb-3" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 14px;">
        <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 28px;"></i>
        <div class="flex-grow-1">
            <div class="fw-bold text-dark" style="font-size: 13.5px;">Formulir Permohonan Cuti siap</div>
            <div class="text-muted" style="font-size: 12px;">Unduh, cetak, lalu mintakan tanda tangan atasan.</div>
        </div>
        <a href="{{ route('portal.cuti.formulir', session('formulir_id')) }}" class="btn btn-primary btn-sm fw-semibold" style="border-radius: 10px;">
            <i class="bi bi-download"></i> Unduh
        </a>
    </div>
@endif

<!-- Leave Requests List -->
<div>
    @forelse($requests as $req)
        <div class="leave-card-item">
            <div class="d-flex align-items-start justify-content-between mb-2">
                <div>
                    <span class="fw-bold text-dark" style="font-size: 14.5px;">{{ $req->jenis_cuti }}</span>
                    @if($req->jenis_absen_label)
                        <div class="text-dark" style="font-size: 12px;">{{ $req->jenis_absen_label }}</div>
                    @endif
                    <div class="text-muted" style="font-size: 11px;">
                        Kode: <strong>{{ $req->request_code }}</strong> • Diajukan: {{ $req->created_at->format('d/m/Y') }}
                    </div>
                </div>

                <!-- Badges required: Pending = Kuning, Disetujui = Hijau, Ditolak = Merah -->
                <div>
                    @if($req->status === 'Pending')
                        <span class="portal-badge pending"><i class="bi bi-hourglass-split"></i> Pending</span>
                    @elseif($req->status === 'Disetujui')
                        <span class="portal-badge disetujui"><i class="bi bi-check-lg"></i> Disetujui</span>
                    @elseif($req->status === 'Ditolak')
                        <span class="portal-badge ditolak"><i class="bi bi-x-lg"></i> Ditolak</span>
                    @else
                        <span class="portal-badge dibatalkan">{{ $req->status }}</span>
                    @endif
                </div>
            </div>

            <div class="p-2 rounded-3 bg-light mb-2 small text-dark">
                <i class="bi bi-calendar3 me-1 text-primary"></i>
                <strong>{{ $req->tanggal_mulai->format('d M Y') }}</strong> s.d. <strong>{{ $req->tanggal_selesai->format('d M Y') }}</strong>
                <span class="text-muted">({{ $req->jumlah_hari }} hari kerja)</span>
            </div>

            <div class="small text-muted mb-2 text-truncate" title="{{ $req->alasan }}">
                <strong>Alasan:</strong> {{ $req->alasan }}
            </div>

            @if($req->catatan_admin)
                <div class="alert alert-light border small py-2 px-2 mb-2 text-dark" style="font-size: 11.5px; border-radius: 8px;">
                    <i class="bi bi-chat-left-quote me-1 text-secondary"></i>
                    <strong>Catatan Admin:</strong> {{ $req->catatan_admin }}
                    @if($req->disetujui_oleh)
                        <span class="text-muted">({{ $req->disetujui_oleh }})</span>
                    @endif
                </div>
            @endif

            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top">
                @if($req->status === 'Pending')
                    <form action="{{ route('portal.cuti.batal', $req->id) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan cuti ini?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px; border-radius: 8px;">
                            <i class="bi bi-trash"></i> Batalkan
                        </button>
                    </form>
                @endif

                @if($req->punyaFormulirCuti() && $req->status !== 'Dibatalkan')
                    <a href="{{ route('portal.cuti.formulir', $req->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 11.5px; border-radius: 8px;">
                        <i class="bi bi-file-earmark-arrow-down"></i> Formulir PDF
                    </a>
                @endif

                <!-- Detail Modal Trigger -->
                <button type="button" class="btn btn-sm btn-light border py-1 px-3" style="font-size: 11.5px; border-radius: 8px;"
                        data-bs-toggle="modal" data-bs-target="#detailModal{{ $req->id }}">
                    <i class="bi bi-eye"></i> Detail
                </button>
            </div>
        </div>

        <!-- Detail Modal for each leave request -->
        <div class="modal fade" id="detailModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow" style="border-radius: 18px;">
                    <div class="modal-header bg-light" style="border-radius: 18px 18px 0 0;">
                        <div>
                            <h6 class="modal-title fw-bold text-dark">Detail Pengajuan: {{ $req->request_code }}</h6>
                            <span class="small text-muted">Tanggal Pengajuan: {{ $req->created_at->format('d F Y, H:i') }}</span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <span class="text-muted small d-block">Jenis Cuti</span>
                                <strong class="text-dark small">{{ $req->jenis_cuti }}</strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted small d-block">Durasi</span>
                                <strong class="text-dark small">{{ $req->jumlah_hari }} Hari Kerja</strong>
                            </div>
                            <div class="col-12 mt-2">
                                <span class="text-muted small d-block">Rentang Tanggal</span>
                                <strong class="text-dark small">{{ $req->tanggal_mulai->format('d M Y') }} s.d. {{ $req->tanggal_selesai->format('d M Y') }}</strong>
                            </div>
                            <div class="col-12 mt-2">
                                <span class="text-muted small d-block">Alasan Cuti</span>
                                <div class="p-2 bg-light rounded text-dark small">{{ $req->alasan }}</div>
                            </div>
                            @if($req->pengganti)
                                <div class="col-12 mt-2">
                                    <span class="text-muted small d-block">Keterangan Handover / Pengganti</span>
                                    <div class="small text-dark">{{ $req->pengganti }}</div>
                                </div>
                            @endif
                        </div>

                        <h6 class="fw-bold small border-top pt-3 mb-2">Riwayat Status (Audit Trail)</h6>
                        <div class="timeline ps-2 border-start border-2 ms-2">
                            @forelse($req->histories as $h)
                                <div class="mb-2 ps-3 position-relative">
                                    <span class="badge bg-primary position-absolute start-0 translate-middle-x" style="width: 8px; height: 8px; border-radius: 50%; top: 6px; padding: 0;"></span>
                                    <div class="small fw-semibold text-dark">{{ $h->aksi }} ({{ $h->status_baru }})</div>
                                    <div class="small text-muted" style="font-size: 11px;">{{ $h->diubah_oleh }} • {{ $h->created_at->format('d/m/Y H:i') }}</div>
                                    @if($h->catatan)
                                        <div class="small text-muted fst-italic" style="font-size: 11px;">"{{ $h->catatan }}"</div>
                                    @endif
                                </div>
                            @empty
                                <div class="small text-muted">Belum ada riwayat tercatat.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="portal-card text-center py-4 text-muted">
            <i class="bi bi-inbox fs-2 d-block mb-2 text-muted"></i>
            <div class="small">Belum ada riwayat pengajuan cuti yang sesuai.</div>
        </div>
    @endforelse

    @if($requests->hasPages())
        <div class="d-flex justify-content-center mt-3">
            {{ $requests->links() }}
        </div>
    @endif
</div>
@endsection

