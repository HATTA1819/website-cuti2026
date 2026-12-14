@extends('layouts.app')

@section('title', 'Kalender Cuti Pegawai')

@push('styles')
<style>
    .calendar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .calendar-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
    }

    .calendar-nav h4 {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 8px;
    }

    .weekday-header {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        letter-spacing: 0.06em;
        padding-bottom: 8px;
        text-transform: uppercase;
    }

    .day-cell {
        aspect-ratio: 1;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 1px solid #f1f5f9;
        background: #ffffff;
        color: #1e293b;
        user-select: none;
    }

    .day-cell.empty {
        background: transparent;
        border-color: transparent;
        cursor: default;
    }

    .day-cell.weekend {
        background-color: #f8fafc;
        color: #94a3b8;
    }

    .day-cell.today {
        border: 2px solid #0f172a !important;
    }

    /* Status Colors */
    .day-cell.status-available:hover {
        border-color: #0b192c;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .day-cell.status-pending {
        background-color: #fef9c3 !important;
        border-color: #fde047 !important;
        color: #854d0e !important;
        cursor: not-allowed;
    }

    .day-cell.status-approved {
        background-color: #d1fae5 !important;
        border-color: #a7f3d0 !important;
        color: #065f46 !important;
        cursor: not-allowed;
    }

    /* Selected state matching Image 3 (Navy Blue with Gold Ring) */
    .day-cell.selected {
        background-color: #0b192c !important;
        color: #ffffff !important;
        border: 2px solid #f59e0b !important;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.3);
    }

    .day-cell.in-range {
        background-color: #162a45 !important;
        color: #ffffff !important;
        border: 1px dashed #f59e0b !important;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        position: absolute;
        top: 6px;
        right: 6px;
    }

    .status-dot.pending { background-color: #eab308; }
    .status-dot.approved { background-color: #10b981; }

    /* Legend Box */
    .legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #64748b;
    }

    .legend-box {
        width: 14px;
        height: 14px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
    }

    .legend-box.available { background: #ffffff; }
    .legend-box.pending { background: #fef9c3; border-color: #fde047; }
    .legend-box.approved { background: #d1fae5; border-color: #a7f3d0; }
    .legend-box.selected { background: #0b192c; border: 2px solid #f59e0b; }
</style>
@endpush

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Kalender Cuti Pegawai</h3>
    <p class="text-muted mb-0" style="font-size: 13.5px;">
        Klik tanggal mulai, lalu tanggal selesai. Tanggal kuning sedang dipesan (Pending) dan hijau sudah Disetujui — keduanya tidak dapat dipilih.
    </p>
</div>

<div class="row g-4">
    <!-- Left Column: Calendar Grid -->
    <div class="col-12 col-lg-8">
        <div class="calendar-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Kalender Bulanan</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Tampilan bulanan — status jadwal seluruh pegawai.</p>
                </div>
            </div>

            <!-- Month Navigation -->
            <div class="calendar-nav">
                <a href="{{ route('kalender.index', ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month]) }}" 
                   class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-1">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <h4>{{ $currentDate->translatedFormat('F Y') }}</h4>
                <a href="{{ route('kalender.index', ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month]) }}" 
                   class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-1">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <!-- Calendar Grid -->
            <div class="calendar-grid">
                <!-- Weekday Headers -->
                <div class="weekday-header">SEN</div>
                <div class="weekday-header">SEL</div>
                <div class="weekday-header">RAB</div>
                <div class="weekday-header">KAM</div>
                <div class="weekday-header">JUM</div>
                <div class="weekday-header text-danger">SAB</div>
                <div class="weekday-header text-danger">MIN</div>

                <!-- Empty days before 1st of month -->
                @for($i = 1; $i < $startDayOfWeek; $i++)
                    <div class="day-cell empty"></div>
                @endfor

                <!-- Month Days -->
                @foreach($daysData as $dayNum => $info)
                    <div class="day-cell status-{{ $info['status'] }} {{ $info['is_weekend'] ? 'weekend' : '' }} {{ $info['is_today'] ? 'today' : '' }}"
                         data-date="{{ $info['date'] }}"
                         data-status="{{ $info['status'] }}"
                         data-weekend="{{ $info['is_weekend'] ? 'true' : 'false' }}"
                         @if(!empty($info['leaves']))
                            title="{{ $info['leaves'][0]['nama'] }} ({{ $info['leaves'][0]['status'] }})"
                         @endif
                    >
                        <span>{{ $dayNum }}</span>
                        @if($info['status'] === 'pending')
                            <span class="status-dot pending"></span>
                        @elseif($info['status'] === 'approved')
                            <span class="status-dot approved"></span>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Legend Bar -->
            <div class="d-flex flex-wrap gap-3 mt-4 pt-3 border-top">
                <div class="legend-item">
                    <div class="legend-box available"></div>
                    <span>Tersedia</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box pending"></div>
                    <span>Sedang Dipesan (Pending)</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box approved"></div>
                    <span>Disetujui</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box selected"></div>
                    <span>Pilihan Anda</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Selected Range & Action Card -->
    <div class="col-12 col-lg-4">
        <div class="calendar-card mb-4">
            <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Rentang Terpilih</h5>
            <p class="text-muted mb-3" style="font-size: 12px;">Pratinjau sebelum diajukan.</p>

            <div class="p-3 rounded-3 mb-3" id="selection-box" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                <div id="selection-text" class="fw-bold text-dark" style="font-size: 14.5px;">
                    Belum ada tanggal dipilih
                </div>
                <div id="selection-days" class="text-muted small mt-1">
                    Silakan klik tanggal mulai pada kalender.
                </div>
            </div>

            <!-- Warning if user selects across blocked days -->
            <div id="conflict-warning" class="alert alert-warning border-0 small py-2 px-3 mb-3 d-none">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <span id="conflict-text"></span>
            </div>

            <form id="apply-form" action="{{ route('cuti.ajukan') }}" method="GET">
                <input type="hidden" name="start_date" id="input_start_date">
                <input type="hidden" name="end_date" id="input_end_date">

                <button type="submit" id="btn-proceed" class="btn btn-bank-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2 mb-2" disabled>
                    <i class="bi bi-box-arrow-up-right"></i>
                    <span>Lanjut Isi Pengajuan</span>
                </button>
            </form>

            <button type="button" id="btn-reset" class="btn btn-link text-decoration-none text-muted w-100 small">
                Reset Pilihan
            </button>
        </div>

        <!-- Anti-Bentrok Backend Notice Box -->
        <div class="p-3 rounded-3 d-flex align-items-start gap-2" style="background-color: #ffffff; border: 1px solid #e2e8f0; font-size: 12px; color: #475569;">
            <i class="bi bi-info-circle text-primary fs-5 mt-1"></i>
            <div>
                <strong>Validasi Anti-Bentrok:</strong>
                Validasi akhir dilakukan di backend: dua pegawai tidak dapat mengunci tanggal yang sama, dan pengajuan yang bertabrakan akan otomatis ditolak sistem.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        let startDate = null;
        let endDate = null;

        const dayCells = document.querySelectorAll('.day-cell:not(.empty)');
        const selectionBox = document.getElementById('selection-box');
        const selectionText = document.getElementById('selection-text');
        const selectionDays = document.getElementById('selection-days');
        const btnProceed = document.getElementById('btn-proceed');
        const btnReset = document.getElementById('btn-reset');
        const inputStartDate = document.getElementById('input_start_date');
        const inputEndDate = document.getElementById('input_end_date');
        const conflictWarning = document.getElementById('conflict-warning');
        const conflictText = document.getElementById('conflict-text');

        dayCells.forEach(cell => {
            cell.addEventListener('click', function () {
                const dateStr = this.dataset.date;
                const status = this.dataset.status;

                // If clicking an approved or pending date
                if (status === 'approved' || status === 'pending') {
                    showWarning(`Tanggal ${formatDateIndo(dateStr)} ${status === 'approved' ? 'sudah disetujui' : 'sedang dipesan (Pending)'} oleh pegawai lain dan tidak dapat dipilih.`);
                    return;
                }

                hideWarning();

                // Selection logic: first click sets start date; second click sets end date
                if (!startDate || (startDate && endDate)) {
                    startDate = dateStr;
                    endDate = null;
                } else if (startDate && !endDate) {
                    if (new Date(dateStr) < new Date(startDate)) {
                        endDate = startDate;
                        startDate = dateStr;
                    } else {
                        endDate = dateStr;
                    }

                    // Check if any date between startDate and endDate is blocked
                    if (hasBlockedDatesInRange(startDate, endDate)) {
                        showWarning('Rentang tanggal yang dipilih melintasi tanggal yang sudah dipesan/disetujui. Silakan pilih rentang lain.');
                        startDate = null;
                        endDate = null;
                    }
                }

                updateCalendarUI();
            });
        });

        btnReset.addEventListener('click', function () {
            startDate = null;
            endDate = null;
            hideWarning();
            updateCalendarUI();
        });

        function hasBlockedDatesInRange(start, end) {
            let s = new Date(start);
            let e = new Date(end);
            let blocked = false;

            dayCells.forEach(cell => {
                let d = new Date(cell.dataset.date);
                if (d >= s && d <= e) {
                    if (cell.dataset.status === 'approved' || cell.dataset.status === 'pending') {
                        blocked = true;
                    }
                }
            });

            return blocked;
        }

        function updateCalendarUI() {
            dayCells.forEach(cell => {
                cell.classList.remove('selected', 'in-range');
                const dateStr = cell.dataset.date;

                if (startDate && !endDate) {
                    if (dateStr === startDate) {
                        cell.classList.add('selected');
                    }
                } else if (startDate && endDate) {
                    const d = new Date(dateStr);
                    const s = new Date(startDate);
                    const e = new Date(endDate);

                    if (dateStr === startDate || dateStr === endDate) {
                        cell.classList.add('selected');
                    } else if (d > s && d < e) {
                        cell.classList.add('in-range');
                    }
                }
            });

            // Update right sidebar
            if (startDate && !endDate) {
                selectionText.textContent = formatDateIndo(startDate);
                selectionDays.textContent = 'Klik tanggal selesai pada kalender.';
                btnProceed.disabled = true;
                inputStartDate.value = startDate;
                inputEndDate.value = startDate;
            } else if (startDate && endDate) {
                const workDays = countWorkDays(startDate, endDate);
                selectionText.textContent = `${formatDateIndo(startDate)} s.d. ${formatDateIndo(endDate)}`;
                selectionDays.textContent = `${workDays} hari kerja (Sabtu & Minggu tidak dihitung)`;
                btnProceed.disabled = (workDays <= 0);
                inputStartDate.value = startDate;
                inputEndDate.value = endDate;
            } else {
                selectionText.textContent = 'Belum ada tanggal dipilih';
                selectionDays.textContent = 'Silakan klik tanggal mulai pada kalender.';
                btnProceed.disabled = true;
                inputStartDate.value = '';
                inputEndDate.value = '';
            }
        }

        function countWorkDays(startStr, endStr) {
            let cur = new Date(startStr);
            let end = new Date(endStr);
            let count = 0;

            while (cur <= end) {
                let dayOfWeek = cur.getDay(); // 0 is Sunday, 6 is Saturday
                if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                    count++;
                }
                cur.setDate(cur.getDate() + 1);
            }
            return count;
        }

        function formatDateIndo(dateStr) {
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const y = parts[0];
                const m = months[parseInt(parts[1], 10) - 1];
                const d = parseInt(parts[2], 10);
                return `${d} ${m} ${y}`;
            }
            return dateStr;
        }

        function showWarning(msg) {
            conflictText.textContent = msg;
            conflictWarning.classList.remove('d-none');
        }

        function hideWarning() {
            conflictWarning.classList.add('d-none');
        }
    });
</script>
@endpush

