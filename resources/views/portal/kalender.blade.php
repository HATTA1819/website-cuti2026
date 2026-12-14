@extends('layouts.portal')

@section('title', 'Kalender Cuti Pegawai')

@push('styles')
<style>
    .cal-nav-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: 1px solid var(--portal-border);
        background: #ffffff;
        color: #334155;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .cal-nav-btn:hover {
        background: #f1f5f9;
        color: #0b192c;
    }

    .portal-cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 6px;
    }

    .cal-weekday {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        padding-bottom: 6px;
        text-transform: uppercase;
    }

    .cal-weekday.weekend {
        color: #ef4444;
    }

    .cal-day-cell {
        aspect-ratio: 1;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 1.5px solid transparent;
        user-select: none;
    }

    .cal-day-cell.empty {
        background: transparent;
        cursor: default;
    }

    /* Colors defined by user specification:
       Hijau = Tersedia
       Kuning = Pending
       Merah = Disetujui
    */
    .cal-day-cell.status-available {
        background-color: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }

    .cal-day-cell.status-available:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
        border-color: #10b981;
    }

    .cal-day-cell.status-pending {
        background-color: #fef9c3;
        color: #854d0e;
        border-color: #fde047;
        cursor: not-allowed;
    }

    .cal-day-cell.status-approved {
        background-color: #fee2e2;
        color: #991b1b;
        border-color: #fca5a5;
        cursor: not-allowed;
    }

    .cal-day-cell.weekend-day {
        opacity: 0.7;
    }

    .cal-day-cell.today {
        outline: 2.5px solid #0b192c;
    }

    .cal-day-cell.active-select {
        background-color: #0b192c !important;
        color: #ffffff !important;
        border-color: #f59e0b !important;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.35);
        transform: scale(1.05);
    }

    .cell-dot {
        width: 5px;
        height: 5px;
        border-radius: 50%;
        position: absolute;
        bottom: 5px;
    }

    .cell-dot.pending { background-color: #d97706; }
    .cell-dot.approved { background-color: #dc2626; }
    .cell-dot.available { background-color: #10b981; }

    /* Legend Box */
    .legend-indicator {
        width: 12px;
        height: 12px;
        border-radius: 4px;
        flex-shrink: 0;
    }

    .legend-indicator.green { background-color: #10b981; }
    .legend-indicator.yellow { background-color: #f59e0b; }
    .legend-indicator.red { background-color: #ef4444; }

    .date-detail-box {
        background-color: #f8fafc;
        border: 1px solid var(--portal-border);
        border-radius: 14px;
        padding: 14px;
    }
</style>
@endpush

@section('content')
<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h3 class="fw-bold mb-0" style="font-size: 20px; color: #0f172a;">Kalender Jadwal Cuti</h3>
        <p class="text-muted mb-0" style="font-size: 12px;">Cek ketersediaan tanggal cuti pegawai.</p>
    </div>
</div>

<!-- Calendar Card -->
<div class="portal-card mb-3">
    <!-- Month Navigation -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="{{ route('portal.kalender', ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month]) }}" class="cal-nav-btn">
            <i class="bi bi-chevron-left"></i>
        </a>
        <h4 class="fw-bold mb-0 text-dark" style="font-size: 16px;">
            {{ $currentDate->translatedFormat('F Y') }}
        </h4>
        <a href="{{ route('portal.kalender', ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month]) }}" class="cal-nav-btn">
            <i class="bi bi-chevron-right"></i>
        </a>
    </div>

    <!-- Weekday Labels -->
    <div class="portal-cal-grid mb-2">
        <div class="cal-weekday">Sen</div>
        <div class="cal-weekday">Sel</div>
        <div class="cal-weekday">Rab</div>
        <div class="cal-weekday">Kam</div>
        <div class="cal-weekday">Jum</div>
        <div class="cal-weekday weekend">Sab</div>
        <div class="cal-weekday weekend">Min</div>

        <!-- Empty cells before 1st of month -->
        @for($i = 1; $i < $startDayOfWeek; $i++)
            <div class="cal-day-cell empty"></div>
        @endfor

        <!-- Month Days -->
        @foreach($daysData as $dayNum => $info)
            <div class="cal-day-cell status-{{ $info['status'] }} {{ $info['is_weekend'] ? 'weekend-day' : '' }} {{ $info['is_today'] ? 'today' : '' }}"
                 data-date="{{ $info['date'] }}"
                 data-day="{{ $dayNum }}"
                 data-status="{{ $info['status'] }}"
                 data-weekend="{{ $info['is_weekend'] ? 'true' : 'false' }}"
                 data-leaves='@json($info["leaves"])'
            >
                <span>{{ $dayNum }}</span>
                @if($info['status'] === 'pending')
                    <span class="cell-dot pending"></span>
                @elseif($info['status'] === 'approved')
                    <span class="cell-dot approved"></span>
                @else
                    <span class="cell-dot available"></span>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Legend Bar (Hijau, Kuning, Merah) -->
    <div class="d-flex flex-wrap justify-content-center gap-3 pt-3 mt-2 border-top" style="font-size: 11.5px;">
        <div class="d-flex align-items-center gap-1">
            <div class="legend-indicator green"></div>
            <span class="text-muted fw-semibold">Tersedia (Hijau)</span>
        </div>
        <div class="d-flex align-items-center gap-1">
            <div class="legend-indicator yellow"></div>
            <span class="text-muted fw-semibold">Pending (Kuning)</span>
        </div>
        <div class="d-flex align-items-center gap-1">
            <div class="legend-indicator red"></div>
            <span class="text-muted fw-semibold">Disetujui (Merah)</span>
        </div>
    </div>
</div>

<!-- Selected Date Information Card (Interactive Display) -->
<div class="portal-card">
    <div class="portal-card-header mb-2">
        <h5 class="portal-card-title">Informasi Tanggal Terpilih</h5>
    </div>

    <div id="date-info-box" class="date-detail-box mb-3">
        <div id="info-header" class="fw-bold text-dark mb-1" style="font-size: 14.5px;">
            Pilih salah satu tanggal pada kalender
        </div>
        <div id="info-sub" class="text-muted small">
            Sentuh tanggal hijau untuk mengecek ketersediaan dan langsung mengajukan cuti.
        </div>
    </div>

    <!-- Dynamic Action Button -->
    <div id="action-wrapper" class="d-none">
        <a href="#" id="btn-apply-selected" class="btn btn-portal-primary w-100 d-flex align-items-center justify-content-center gap-2 py-2">
            <i class="bi bi-file-earmark-plus"></i>
            <span>Ajukan Cuti pada Tanggal Ini</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dayCells = document.querySelectorAll('.cal-day-cell:not(.empty)');
        const dateInfoBox = document.getElementById('date-info-box');
        const infoHeader = document.getElementById('info-header');
        const infoSub = document.getElementById('info-sub');
        const actionWrapper = document.getElementById('action-wrapper');
        const btnApply = document.getElementById('btn-apply-selected');

        dayCells.forEach(cell => {
            cell.addEventListener('click', function () {
                dayCells.forEach(c => c.classList.remove('active-select'));
                this.classList.add('active-select');

                const dateStr = this.dataset.date;
                const status = this.dataset.status;
                const isWeekend = this.dataset.weekend === 'true';
                const leaves = JSON.parse(this.dataset.leaves || '[]');

                const formattedDate = formatDateIndo(dateStr);

                if (status === 'available') {
                    if (isWeekend) {
                        infoHeader.innerHTML = `<span class="text-secondary"><i class="bi bi-calendar-x me-1"></i> ${formattedDate} — Akhir Pekan</span>`;
                        infoSub.innerHTML = `Hari Sabtu/Minggu merupakan hari libur operasional bank dan tidak dihitung ke kuota cuti.`;
                        actionWrapper.classList.add('d-none');
                    } else {
                        infoHeader.innerHTML = `<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> ${formattedDate} — Tersedia</span>`;
                        infoSub.innerHTML = `Tanggal ini belum diambil oleh pegawai lain. Anda dapat memilih tanggal ini untuk pengajuan cuti resmi.`;
                        btnApply.href = `{{ route('portal.cuti.ajukan') }}?start_date=${dateStr}&end_date=${dateStr}`;
                        actionWrapper.classList.remove('d-none');
                    }
                } else if (status === 'pending') {
                    infoHeader.innerHTML = `<span class="text-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> ${formattedDate} — Sedang Dipesan (Pending)</span>`;
                    let names = leaves.map(l => `<strong>${l.nama}</strong> (${l.divisi || 'Bank'})`).join(', ');
                    infoSub.innerHTML = `Tanggal ini sedang diajukan oleh: ${names}. Status masih Pending verifikasi admin dan terkunci bagi pegawai lain.`;
                    actionWrapper.classList.add('d-none');
                } else if (status === 'approved') {
                    infoHeader.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i> ${formattedDate} — Sudah Disetujui (Terisi)</span>`;
                    let names = leaves.map(l => `<strong>${l.nama}</strong> (${l.jenis})`).join(', ');
                    infoSub.innerHTML = `Jadwal cuti pada tanggal ini telah disetujui resmi untuk: ${names}. Tanggal tidak dapat dipilih.`;
                    actionWrapper.classList.add('d-none');
                }
            });
        });

        function formatDateIndo(dateStr) {
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const y = parts[0];
                const m = months[parseInt(parts[1], 10) - 1];
                const d = parseInt(parts[2], 10);
                return `${d} ${m} ${y}`;
            }
            return dateStr;
        }
    });
</script>
@endpush

