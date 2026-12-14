@extends('layouts.app')

@section('title', 'Form Pengajuan Cuti')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Form Pengajuan Cuti</h3>
    <p class="text-muted mb-0" style="font-size: 13.5px;">Lengkapi formulir resmi pengajuan cuti Anda.</p>
</div>

<div class="row g-4">
    <!-- Left Column: Data Pengajuan Form -->
    <div class="col-12 col-lg-8">
        <div class="card-bank">
            <div class="card-bank-header">
                <div>
                    <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Data Pengajuan</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Validasi tanggal dan kuota dilakukan otomatis oleh sistem.</p>
                </div>
            </div>
            <div class="card-bank-body">
                <form action="{{ route('cuti.store') }}" method="POST" id="leaveForm">
                    @csrf

                    <!-- Jenis Cuti -->
                    <div class="mb-3">
                        <label for="jenis_cuti" class="form-label fw-semibold" style="font-size: 13px;">Jenis Cuti</label>
                        <select name="jenis_cuti" id="jenis_cuti" class="form-select" required>
                            <option value="Cuti Tahunan" {{ old('jenis_cuti') === 'Cuti Tahunan' ? 'selected' : '' }}>Cuti Tahunan</option>
                            <option value="Cuti Sakit" {{ old('jenis_cuti') === 'Cuti Sakit' ? 'selected' : '' }}>Cuti Sakit</option>
                            <option value="Cuti Alasan Penting" {{ old('jenis_cuti') === 'Cuti Alasan Penting' ? 'selected' : '' }}>Cuti Alasan Penting</option>
                            <option value="Cuti Melahirkan" {{ old('jenis_cuti') === 'Cuti Melahirkan' ? 'selected' : '' }}>Cuti Melahirkan</option>
                            <option value="Cuti Bersama" {{ old('jenis_cuti') === 'Cuti Bersama' ? 'selected' : '' }}>Cuti Bersama</option>
                        </select>
                    </div>

                    <!-- Date Range Inputs -->
                    <div class="row g-3 mb-2">
                        <div class="col-12 col-sm-6">
                            <label for="tanggal_mulai" class="form-label fw-semibold" style="font-size: 13px;">Tanggal Mulai</label>
                            <div class="input-group">
                                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" 
                                       value="{{ old('tanggal_mulai', $startDate) }}" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="tanggal_selesai" class="form-label fw-semibold" style="font-size: 13px;">Tanggal Selesai</label>
                            <div class="input-group">
                                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" 
                                       value="{{ old('tanggal_selesai', $endDate) }}" required>
                            </div>
                        </div>
                    </div>

                    <!-- Work days calculation helper -->
                    <div class="mb-4">
                        <div id="workDaysInfo" class="small text-muted">
                            Pilih rentang tanggal untuk melihat jumlah hari kerja.
                        </div>
                    </div>

                    <!-- Alasan Cuti -->
                    <div class="mb-3">
                        <label for="alasan" class="form-label fw-semibold" style="font-size: 13px;">Alasan Cuti</label>
                        <textarea class="form-control" id="alasan" name="alasan" rows="3" 
                                  placeholder="Tuliskan alasan lengkap pengajuan cuti..." required>{{ old('alasan') }}</textarea>
                    </div>

                    <!-- Pegawai Pengganti / Handover -->
                    <div class="mb-4">
                        <label for="pengganti" class="form-label fw-semibold" style="font-size: 13px;">Pegawai Pengganti / Kontak Handover</label>
                        <input type="text" class="form-control" id="pengganti" name="pengganti" 
                               value="{{ old('pengganti') }}" placeholder="cth: Rina — Teller (ext. 212)">
                        <div class="form-text" style="font-size: 11.5px;">Nama rekan kerja yang memegang handover tugas saat Anda cuti.</div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="btnSubmit" class="btn btn-bank-primary d-flex align-items-center gap-2">
                        <i class="bi bi-send-fill"></i>
                        <span>Kirim Pengajuan</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Kuota Cuti Anda Card -->
    <div class="col-12 col-lg-4">
        <div class="card-bank mb-4">
            <div class="card-bank-header">
                <div>
                    <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Kuota Cuti Anda</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Tahun {{ $currentYear }}</p>
                </div>
            </div>
            <div class="card-bank-body">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted" style="font-size: 13.5px;">Kuota</span>
                    <span class="fw-bold text-dark" style="font-size: 14px;">{{ $user->kuota_cuti }} hari</span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted" style="font-size: 13.5px;">Terpakai</span>
                    <span class="fw-bold text-dark" style="font-size: 14px;">{{ $user->cuti_terpakai }} hari</span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-3">
                    <span class="text-dark fw-semibold" style="font-size: 14px;">Sisa</span>
                    <span class="fw-bold text-success" style="font-size: 18px;">{{ $user->sisa_cuti }} hari</span>
                </div>

                <div class="p-3 rounded-3 mt-2" style="background-color: #f8fafc; border: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Pengajuan berstatus <strong>Pending</strong> akan mengunci tanggal yang dipilih sampai Admin memutuskan.
                </div>
            </div>
        </div>

        <div class="card-bank">
            <div class="card-bank-body">
                <h6 class="fw-bold text-dark mb-2" style="font-size: 13.5px;">Butuh Memeriksa Kalender?</h6>
                <p class="text-muted small mb-3">Lihat tanggal yang sedang dipesan rekan kerja lain sebelum mengajukan.</p>
                <a href="{{ route('kalender.index') }}" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="bi bi-calendar3 me-1"></i> Buka Kalender Cuti
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputStart = document.getElementById('tanggal_mulai');
        const inputEnd = document.getElementById('tanggal_selesai');
        const infoDiv = document.getElementById('workDaysInfo');
        const userSisaCuti = {{ $user->sisa_cuti }};
        const jenisCutiSelect = document.getElementById('jenis_cuti');

        function updateWorkDays() {
            const startVal = inputStart.value;
            const endVal = inputEnd.value;

            if (!startVal || !endVal) {
                infoDiv.innerHTML = '<span class="text-muted">Pilih rentang tanggal untuk melihat jumlah hari kerja.</span>';
                return;
            }

            const startDate = new Date(startVal);
            const endDate = new Date(endVal);

            if (endDate < startDate) {
                infoDiv.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i> Tanggal selesai tidak boleh lebih awal dari tanggal mulai.</span>';
                return;
            }

            let cur = new Date(startDate);
            let workDays = 0;
            while (cur <= endDate) {
                const day = cur.getDay();
                if (day !== 0 && day !== 6) { // 0: Sunday, 6: Saturday
                    workDays++;
                }
                cur.setDate(cur.getDate() + 1);
            }

            if (workDays === 0) {
                infoDiv.innerHTML = '<span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i> Rentang hanya mencakup hari libur/akhir pekan (0 hari kerja).</span>';
            } else {
                let text = `<strong>${workDays} hari kerja</strong> (Sabtu & Minggu tidak dihitung).`;
                if (jenisCutiSelect.value === 'Cuti Tahunan') {
                    if (workDays > userSisaCuti) {
                        text += ` <span class="text-danger fw-bold ms-1">(Melebihi sisa kuota Anda: ${userSisaCuti} hari)</span>`;
                    } else {
                        text += ` <span class="text-success ms-1">(Sisa kuota setelah cuti: ${userSisaCuti - workDays} hari)</span>`;
                    }
                }
                infoDiv.innerHTML = `<span class="text-primary"><i class="bi bi-check2-circle me-1"></i> ${text}</span>`;
            }
        }

        inputStart.addEventListener('change', function () {
            if (!inputEnd.value || new Date(inputEnd.value) < new Date(this.value)) {
                inputEnd.value = this.value;
            }
            updateWorkDays();
        });

        inputEnd.addEventListener('change', updateWorkDays);
        jenisCutiSelect.addEventListener('change', updateWorkDays);

        // Initial calculation if pre-filled
        if (inputStart.value && inputEnd.value) {
            updateWorkDays();
        }
    });
</script>
@endpush

