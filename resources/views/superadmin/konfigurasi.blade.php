@extends('layouts.app')

@section('title', 'Konfigurasi Sistem')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Konfigurasi Kuota</h3>
    <p class="text-muted mb-0" style="font-size: 13.5px;">
        Pengaturan kuota cuti dan identitas bank.
    </p>
</div>

<!-- Configuration Form Card -->
<div class="card-bank mb-4">
    <div class="card-bank-header">
        <div>
            <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Pengaturan Kuota</h5>
            <p class="text-muted mb-0" style="font-size: 12px;">Sesuaikan konfigurasi institusi bank.</p>
        </div>
    </div>
    <div class="card-bank-body">
        <form action="{{ route('superadmin.konfigurasi.save') }}" method="POST">
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-dark">Nama Bank</label>
                    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $bankName) }}" required>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-dark">Nama Kantor Cabang</label>
                    <input type="text" name="branch_name" class="form-control" value="{{ old('branch_name', $branchName) }}" required>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-dark">Kuota Cuti Tahunan Default (Hari)</label>
                    <input type="number" name="default_annual_leave" class="form-control" value="{{ old('default_annual_leave', $defaultLeave) }}" min="1" max="50" required>
                    <div class="form-text small">Kuota standar awal bagi setiap pegawai baru.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-bank-primary d-flex align-items-center gap-2">
                <i class="bi bi-check2-circle"></i>
                <span>Simpan Konfigurasi Sistem</span>
            </button>
        </form>
    </div>
</div>

<!-- Tanggal Merah / Hari Libur Nasional -->
<div class="card-bank mb-4">
    <div class="card-bank-header">
        <div>
            <h5 class="fw-bold mb-1" style="font-size: 15px; color: #0f172a;">Tanggal Merah (Hari Libur Nasional)</h5>
            <p class="text-muted mb-0" style="font-size: 12px;">
                Tidak dihitung sebagai hari kerja saat menghitung cuti, termasuk aturan Block Leave {{ \App\Support\JenisAbsen::BLOCK_LEAVE_HARI }} hari kerja.
                Saat ini: <strong>{{ $hariLiburCount }} tanggal</strong>.
            </p>
        </div>
    </div>
    <div class="card-bank-body">
        <form action="{{ route('superadmin.konfigurasi.hari_libur') }}" method="POST">
            @csrf
            <label class="form-label small fw-semibold text-dark">Daftar tanggal merah — satu baris per tanggal</label>
            <textarea name="hari_libur" class="form-control font-monospace small @error('hari_libur') is-invalid @enderror" rows="12"
                      placeholder="2026-12-25 Hari Raya Natal">{{ old('hari_libur', $hariLiburText) }}</textarea>
            @error('hari_libur')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text small">
                Format: <code>YYYY-MM-DD Nama Libur</code>. Sesuaikan setiap tahun dengan SKB 3 Menteri tentang Hari Libur Nasional.
            </div>

            <button type="submit" class="btn btn-bank-primary d-flex align-items-center gap-2 mt-3">
                <i class="bi bi-calendar-x"></i>
                <span>Simpan Tanggal Merah</span>
            </button>
        </form>
    </div>
</div>
@endsection

