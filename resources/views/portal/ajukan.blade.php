@extends('layouts.portal')

@section('title', 'Ajukan Izin / Cuti')

@php
    $oldJenis = old('jenis_pengajuan');
    $oldKategori = old('kategori');
    $oldAbsen = old('jenis_absen');
    $jenisMeta = [
        'Izin' => ['icon' => 'bi-clipboard2-check', 'desc' => 'Sakit, duka, keagamaan, urusan pribadi'],
        'Cuti' => ['icon' => 'bi-airplane', 'desc' => 'Cuti tahunan & cuti persalinan'],
    ];
@endphp

@push('styles')
<style>
    .form-wrap { max-width: 640px; margin: 0 auto; }

    .step-label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 10px;
    }

    .step-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #0b192c;
        color: #fff;
        font-size: 11.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .step-block { margin-bottom: 20px; }
    .step-block[hidden] { display: none !important; }

    /* Kartu pilihan (radio) */
    .choice-input { position: absolute; opacity: 0; pointer-events: none; }

    .choice-card {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        border: 1.5px solid var(--portal-border);
        border-radius: 14px;
        padding: 12px;
        cursor: pointer;
        height: 100%;
        transition: border-color .15s ease, background-color .15s ease;
        margin: 0;
    }

    .choice-input:checked + .choice-card {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
    }

    .choice-input:focus-visible + .choice-card { outline: 2px solid #2563eb; outline-offset: 2px; }

    .choice-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #f1f5f9;
        color: #1e3a8a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .choice-input:checked + .choice-card .choice-icon { background: #2563eb; color: #fff; }

    .choice-title { font-size: 14px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .choice-desc { font-size: 11.5px; color: #64748b; margin-top: 2px; line-height: 1.3; }

    .jenis-card { flex-direction: column; text-align: center; padding: 16px 10px; }
    .jenis-card .choice-icon { width: 46px; height: 46px; font-size: 22px; }

    /* Daftar jenis absen */
    .absen-list {
        background: #fff;
        border: 1px solid var(--portal-border);
        border-radius: 14px;
        overflow: hidden;
    }

    .absen-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        margin: 0;
        font-size: 14px;
        color: #0f172a;
    }

    .absen-list .absen-item:last-child .absen-row { border-bottom: none; }

    .absen-code {
        min-width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .absen-check {
        margin-left: auto;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        flex-shrink: 0;
    }

    .absen-note { font-size: 11.5px; color: #64748b; font-weight: 400; margin-top: 1px; }

    .absen-row.is-locked { cursor: not-allowed; background: #f8fafc; color: #94a3b8; }
    .absen-row.is-locked .absen-note { color: #b45309; }
    .absen-row.is-locked .absen-check { visibility: hidden; }

    .rule-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 12.5px;
        margin-bottom: 12px;
    }

    .choice-input:checked + .absen-row { background: #eff6ff; font-weight: 600; }
    .choice-input:checked + .absen-row .absen-code { background: #2563eb; color: #fff; }
    .choice-input:checked + .absen-row .absen-check { border: 6px solid #2563eb; }

    /* Ringkasan & input */
    .portal-input { border-radius: 12px; padding: 11px 12px; font-size: 14px; }

    .quota-hint {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 12.5px;
        color: #065f46;
        margin-top: 10px;
    }

    .days-info {
        font-size: 12.5px;
        border-radius: 12px;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid var(--portal-border);
        margin-top: 10px;
    }

    .summary-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1e3a8a;
        border-radius: 99px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-submit {
        border-radius: 14px;
        padding: 13px;
        font-size: 15px;
    }
</style>
@endpush

@section('content')
<div class="form-wrap">
    <div class="mb-3">
        <h1 class="fw-bold mb-1" style="font-size: 20px; color: #0f172a;">Ajukan Izin / Cuti</h1>
        <p class="text-muted mb-0" style="font-size: 12.5px;">Pilih jenis pengajuan, lalu lengkapi tanggal dan keterangan.</p>
    </div>

    <form action="{{ route('portal.cuti.store') }}" method="POST" id="portalLeaveForm" novalidate>
        @csrf

        {{-- LANGKAH 1: Izin / Cuti --}}
        <div class="step-block">
            <div class="step-label"><span class="step-num">1</span> Pilih Jenis</div>
            <div class="row g-2">
                @foreach($jenisTree as $jenis => $kategoriList)
                    <div class="col-6">
                        <input type="radio" class="choice-input" name="jenis_pengajuan" id="jenis_{{ $jenis }}"
                               value="{{ $jenis }}" @checked($oldJenis === $jenis)>
                        <label for="jenis_{{ $jenis }}" class="choice-card jenis-card">
                            <span class="choice-icon"><i class="bi {{ $jenisMeta[$jenis]['icon'] ?? 'bi-circle' }}"></i></span>
                            <span>
                                <span class="choice-title d-block">{{ $jenis }}</span>
                                <span class="choice-desc d-block">{{ $jenisMeta[$jenis]['desc'] ?? '' }}</span>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- LANGKAH 2: Kategori --}}
        <div class="step-block" id="stepKategori" @if(! $oldJenis) hidden @endif>
            <div class="step-label"><span class="step-num">2</span> Pilih Kategori <span id="kategoriJenisLabel" class="fw-normal text-muted">{{ $oldJenis }}</span></div>
            <div class="row g-2">
                @foreach($jenisTree as $jenis => $kategoriList)
                    @foreach($kategoriList as $kategori => $meta)
                        @php $kid = 'kat_'.\Illuminate\Support\Str::slug($jenis.'-'.$kategori); @endphp
                        <div class="col-12 col-sm-6 kategori-item" data-jenis="{{ $jenis }}" @if($oldJenis !== $jenis) hidden @endif>
                            <input type="radio" class="choice-input" name="kategori" id="{{ $kid }}"
                                   value="{{ $kategori }}" data-jenis="{{ $jenis }}"
                                   @checked($oldJenis === $jenis && $oldKategori === $kategori)>
                            <label for="{{ $kid }}" class="choice-card">
                                <span class="choice-icon"><i class="bi {{ $meta['icon'] }}"></i></span>
                                <span>
                                    <span class="choice-title d-block">{{ $kategori }}</span>
                                    <span class="choice-desc d-block">{{ $meta['deskripsi'] }}</span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>

        {{-- LANGKAH 3: Jenis Absen --}}
        <div class="step-block" id="stepAbsen" @if(! $oldKategori) hidden @endif>
            <div class="step-label"><span class="step-num">3</span> Pilih Jenis Absen</div>
            <div class="absen-list">
                @foreach($jenisTree as $jenis => $kategoriList)
                    @foreach($kategoriList as $kategori => $meta)
                        @foreach($meta['items'] as $item)
                            @php
                                $aid = 'abs_'.\Illuminate\Support\Str::slug($jenis.'-'.$kategori.'-'.$item['nama']);
                                $catatan = $item['catatan'] ?? null;
                                $terkunci = false;

                                if ($item['nama'] === \App\Support\JenisAbsen::POTONG_CUTI) {
                                    if (! $blockLeave) {
                                        $terkunci = true;
                                        $catatan = 'Terkunci · Ajukan Block Leave terlebih dahulu';
                                    } elseif ($blockLeave->status !== 'Disetujui') {
                                        $terkunci = true;
                                        $catatan = 'Terkunci · Block Leave Anda masih menunggu persetujuan';
                                    } else {
                                        $catatan = 'Untuk tanggal setelah '.$blockLeave->tanggal_selesai->translatedFormat('d M Y');
                                    }
                                }

                                if ($item['nama'] === \App\Support\JenisAbsen::BLOCK_LEAVE && $blockLeave) {
                                    $terkunci = true;
                                    $catatan = 'Sudah diajukan tahun ini ('.$blockLeave->status.')';
                                }
                            @endphp
                            <div class="absen-item" data-jenis="{{ $jenis }}" data-kategori="{{ $kategori }}"
                                 @if(! ($oldJenis === $jenis && $oldKategori === $kategori)) hidden @endif>
                                <input type="radio" class="choice-input" name="jenis_absen" id="{{ $aid }}"
                                       value="{{ $item['nama'] }}" @disabled($terkunci)
                                       @checked(! $terkunci && $oldJenis === $jenis && $oldKategori === $kategori && $oldAbsen === $item['nama'])>
                                <label for="{{ $aid }}" class="absen-row {{ $terkunci ? 'is-locked' : '' }}">
                                    <span class="absen-code">
                                        @if($terkunci)<i class="bi bi-lock-fill"></i>@else{{ $item['kode'] ?? '–' }}@endif
                                    </span>
                                    <span>
                                        <span class="d-block">{{ $item['nama'] }}</span>
                                        @if($catatan)
                                            <span class="absen-note d-block">{{ $catatan }}</span>
                                        @endif
                                    </span>
                                    <span class="absen-check"></span>
                                </label>
                            </div>
                        @endforeach
                    @endforeach
                @endforeach
            </div>
        </div>

        {{-- LANGKAH 4: Tanggal & Keterangan --}}
        <div class="step-block" id="stepDetail" @if(! $oldAbsen) hidden @endif>
            <div class="step-label"><span class="step-num">4</span> Tanggal & Keterangan</div>

            <div class="mb-3">
                <span class="summary-chip" id="summaryChip"><i class="bi bi-tag"></i> <span></span></span>
            </div>

            <div class="rule-box" id="ruleBlockLeave" hidden>
                <i class="bi bi-info-circle me-1"></i>
                <strong>Block Leave wajib {{ \App\Support\JenisAbsen::BLOCK_LEAVE_HARI }} hari kerja berturut-turut.</strong>
                Sabtu, Minggu, dan tanggal merah tidak dihitung. Pilih tanggal mulai, tanggal selesai akan terisi otomatis.
            </div>

            <div class="rule-box" id="rulePotongCuti" hidden>
                <i class="bi bi-info-circle me-1"></i>
                Ijin Potong Cuti hanya untuk tanggal <strong>setelah Block Leave Anda selesai</strong>
                @if($blockLeave && $blockLeave->status === 'Disetujui')
                    ({{ $blockLeave->tanggal_selesai->translatedFormat('d M Y') }}).
                @endif
            </div>

            <div class="row g-2">
                <div class="col-6">
                    <label for="tanggal_mulai" class="form-label small fw-semibold text-dark mb-1">Mulai</label>
                    <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control portal-input"
                           value="{{ old('tanggal_mulai', $startDate) }}" min="{{ now()->toDateString() }}" required>
                </div>
                <div class="col-6">
                    <label for="tanggal_selesai" class="form-label small fw-semibold text-dark mb-1">Selesai</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control portal-input"
                           value="{{ old('tanggal_selesai', $endDate) }}" min="{{ now()->toDateString() }}" required>
                </div>
            </div>
            <p class="text-muted mt-1 mb-0" style="font-size: 11.5px;">
                <i class="bi bi-info-circle me-1"></i>Tanggal merah (hari libur nasional) tidak bisa dipilih sebagai tanggal mulai/selesai.
            </p>

            <div id="calcDaysDisplay" class="days-info text-muted">
                Pilih tanggal mulai & selesai untuk menghitung hari kerja.
            </div>

            <div id="quotaHint" class="quota-hint" hidden>
                <span><i class="bi bi-shield-check me-1"></i> Sisa kuota cuti tahunan {{ $currentYear }}</span>
                <strong>{{ $user->sisa_cuti }} hari</strong>
            </div>

            <div class="mt-3">
                <label for="alasan" class="form-label small fw-semibold text-dark mb-1">Keterangan <span class="text-danger">*</span></label>
                <textarea name="alasan" id="alasan" class="form-control portal-input" rows="3"
                          placeholder="Jelaskan keperluan Anda secara singkat..." required>{{ old('alasan') }}</textarea>
            </div>

            <div class="mt-3" id="penggantiUmum">
                <label for="keterangan_tambahan" class="form-label small fw-semibold text-dark mb-1">Pengganti / Handover <span class="text-muted fw-normal">(opsional)</span></label>
                <input type="text" name="keterangan_tambahan" id="keterangan_tambahan" class="form-control portal-input"
                       value="{{ old('keterangan_tambahan') }}" placeholder="cth: Rina — Teller (ext. 202)">
            </div>

            {{-- LANGKAH 5 (khusus Cuti): isian Formulir Permohonan Cuti yang bisa diunduh --}}
            @php $fa = fn (string $k) => old('formulir.'.$k, $formulirAwal[$k] ?? ''); @endphp
            <div id="formulirSection" class="mt-4" @if($oldJenis !== 'Cuti') hidden @endif>
                <div class="step-label"><span class="step-num">5</span> Data Formulir Cuti</div>

                <div class="rule-box">
                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    Data ini dicetak ke <strong>Formulir Permohonan Cuti</strong> yang bisa Anda unduh setelah mengirim.
                    Nama, NIP, dan Divisi terisi otomatis: <strong>{{ $user->name }}</strong> · {{ $user->nip }} · {{ $user->divisi }}.
                    @if(! empty($formulirAwal))
                        <div class="mt-1 text-muted">Sebagian isian diambil dari formulir terakhir Anda, periksa kembali.</div>
                    @endif
                </div>

                <div class="row g-2">
                    <div class="col-12">
                        <label for="f_mulai_dinas" class="form-label small fw-semibold text-dark mb-1">Mulai Dinas <span class="text-danger">*</span></label>
                        <input type="date" name="formulir[mulai_dinas]" id="f_mulai_dinas" class="form-control portal-input form-cuti-required"
                               value="{{ $fa('mulai_dinas') }}" max="{{ now()->toDateString() }}">
                    </div>

                    <div class="col-12">
                        <label for="f_alamat_cuti" class="form-label small fw-semibold text-dark mb-1">Alamat lengkap & telepon selama cuti <span class="text-danger">*</span></label>
                        <textarea name="formulir[alamat_cuti]" id="f_alamat_cuti" class="form-control portal-input form-cuti-required" rows="3"
                                  placeholder="cth: Dusun Kereteg RT 008 RW 003, Desa ..., Kab. Ciamis - 0822xxxxxxxx">{{ $fa('alamat_cuti') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="f_keterangan_lain" class="form-label small fw-semibold text-dark mb-1">Keterangan lain dari pemohon <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="formulir[keterangan_lain]" id="f_keterangan_lain" class="form-control portal-input"
                               value="{{ old('formulir.keterangan_lain') }}" placeholder="Kosongkan untuk memakai jenis cuti (mis. Block Leave)">
                    </div>

                    <div class="col-12 mt-3"><div class="small fw-bold text-dark">Selama cuti tugas digantikan oleh</div></div>
                    <div class="col-6">
                        <label for="f_pengganti_1" class="form-label small text-dark mb-1">Pengganti 1 <span class="text-danger">*</span></label>
                        <input type="text" name="formulir[pengganti_1]" id="f_pengganti_1" class="form-control portal-input form-cuti-required"
                               value="{{ $fa('pengganti_1') }}" placeholder="Nama">
                    </div>
                    <div class="col-6">
                        <label for="f_pengganti_2" class="form-label small text-dark mb-1">Pengganti 2</label>
                        <input type="text" name="formulir[pengganti_2]" id="f_pengganti_2" class="form-control portal-input"
                               value="{{ $fa('pengganti_2') }}" placeholder="Nama (opsional)">
                    </div>

                    <div class="col-12 mt-3">
                        <label for="f_no_rekening" class="form-label small fw-semibold text-dark mb-1">No. Rekening (tunjangan cuti) <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" inputmode="numeric" name="formulir[no_rekening]" id="f_no_rekening" class="form-control portal-input"
                               value="{{ $fa('no_rekening') }}" placeholder="Kosongkan bila tidak ada">
                    </div>

                    <div class="col-12 mt-3"><div class="small fw-bold text-dark">Tanda tangan</div></div>
                    <div class="col-12">
                        <label for="f_kota" class="form-label small text-dark mb-1">Kota penandatanganan <span class="text-danger">*</span></label>
                        <input type="text" name="formulir[kota]" id="f_kota" class="form-control portal-input form-cuti-required"
                               value="{{ $fa('kota') }}" placeholder="cth: Tasikmalaya">
                    </div>
                    <div class="col-6">
                        <label for="f_kepala_unit_nama" class="form-label small text-dark mb-1">Nama Kepala Unit Kerja</label>
                        <input type="text" name="formulir[kepala_unit_nama]" id="f_kepala_unit_nama" class="form-control portal-input"
                               value="{{ $fa('kepala_unit_nama') }}" placeholder="Yang mengetahui">
                    </div>
                    <div class="col-6">
                        <label for="f_kepala_unit_jabatan" class="form-label small text-dark mb-1">Jabatan</label>
                        <input type="text" name="formulir[kepala_unit_jabatan]" id="f_kepala_unit_jabatan" class="form-control portal-input"
                               value="{{ $fa('kepala_unit_jabatan') }}" placeholder="cth: Branch Manager">
                    </div>
                    <div class="col-6">
                        <label for="f_penyetuju_nama" class="form-label small text-dark mb-1">Nama Penyetuju</label>
                        <input type="text" name="formulir[penyetuju_nama]" id="f_penyetuju_nama" class="form-control portal-input"
                               value="{{ $fa('penyetuju_nama') }}" placeholder="Yang menyetujui">
                    </div>
                    <div class="col-6">
                        <label for="f_penyetuju_jabatan" class="form-label small text-dark mb-1">Jabatan</label>
                        <input type="text" name="formulir[penyetuju_jabatan]" id="f_penyetuju_jabatan" class="form-control portal-input"
                               value="{{ $fa('penyetuju_jabatan') }}" placeholder="cth: Area Service Manager">
                    </div>
                    <div class="col-12">
                        <div class="form-text" style="font-size: 11px;">Nama penandatangan boleh dikosongkan, nanti diisi tangan pada formulir cetak.</div>
                    </div>
                </div>
            </div>

            <button type="submit" id="btnKirim" class="btn btn-portal-primary btn-submit w-100 mt-4 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-send-fill"></i>
                <span id="btnKirimText">Kirim Pengajuan</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('portalLeaveForm');
        const stepKategori = document.getElementById('stepKategori');
        const stepAbsen = document.getElementById('stepAbsen');
        const stepDetail = document.getElementById('stepDetail');
        const kategoriJenisLabel = document.getElementById('kategoriJenisLabel');
        const summaryChip = document.querySelector('#summaryChip span');
        const quotaHint = document.getElementById('quotaHint');
        const btnText = document.getElementById('btnKirimText');
        const inputStart = document.getElementById('tanggal_mulai');
        const inputEnd = document.getElementById('tanggal_selesai');
        const display = document.getElementById('calcDaysDisplay');
        const userSisa = {{ (int) $user->sisa_cuti }};
        const kategoriPotongKuota = @json($kategoriPotongKuota);
        const hariLibur = @json((object) $hariLibur);
        const BLOCK_LEAVE = @json(\App\Support\JenisAbsen::BLOCK_LEAVE);
        const BLOCK_LEAVE_HARI = {{ \App\Support\JenisAbsen::BLOCK_LEAVE_HARI }};
        const POTONG_CUTI = @json(\App\Support\JenisAbsen::POTONG_CUTI);
        const todayIso = @json(now()->toDateString());
        const potongCutiMin = @json($blockLeave && $blockLeave->status === 'Disetujui' ? $blockLeave->tanggal_selesai->copy()->addDay()->toDateString() : null);
        const ruleBlockLeave = document.getElementById('ruleBlockLeave');
        const rulePotongCuti = document.getElementById('rulePotongCuti');
        let rangeHasHoliday = false;

        const checked = (name) => form.querySelector(`input[name="${name}"]:checked`);
        const absenValue = () => checked('jenis_absen')?.value;

        // Tanggal diproses sebagai tanggal lokal agar tidak bergeser zona waktu
        const parseIso = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
        const toIso = (dt) => `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
        const isWorkDay = (dt) => dt.getDay() !== 0 && dt.getDay() !== 6 && !hariLibur[toIso(dt)];
        const fmt = (dt) => dt.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });

        // Tanggal merah tidak boleh dipilih sebagai tanggal mulai/selesai (boleh ada di tengah rentang).
        function rejectIfHoliday(input, label) {
            const iso = input.value;
            if (!iso || !hariLibur[iso]) return false;

            const nama = hariLibur[iso];
            input.value = '';
            display.className = 'days-info text-danger';
            display.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i> Tanggal ${label} tidak boleh tanggal merah: <strong>${fmt(parseIso(iso))} (${nama})</strong>. Silakan pilih tanggal lain.`;

            return true;
        }

        function nthWorkDayFrom(startIso, n) {
            const cur = parseIso(startIso);
            let count = 0;
            for (let i = 0; i < 60; i++) {
                if (isWorkDay(cur) && ++count === n) return toIso(cur);
                cur.setDate(cur.getDate() + 1);
            }
            return null;
        }

        function applyAbsenRules() {
            const absen = absenValue();
            const isBlock = absen === BLOCK_LEAVE;
            const isPotong = absen === POTONG_CUTI;

            ruleBlockLeave.hidden = !isBlock;
            rulePotongCuti.hidden = !isPotong;

            // Isian Formulir Permohonan Cuti hanya untuk jenis Cuti
            const isCuti = checked('jenis_pengajuan')?.value === 'Cuti';
            document.getElementById('formulirSection').hidden = !isCuti;
            document.getElementById('penggantiUmum').hidden = isCuti;
            form.querySelectorAll('.form-cuti-required').forEach(el => el.required = isCuti);

            // Block Leave: tanggal selesai dihitung otomatis dari tanggal mulai
            inputEnd.readOnly = isBlock;
            inputEnd.classList.toggle('bg-light', isBlock);

            const minStart = isPotong && potongCutiMin && potongCutiMin > todayIso ? potongCutiMin : todayIso;
            inputStart.min = minStart;
            if (inputStart.value && inputStart.value < minStart) inputStart.value = '';

            if (isBlock && inputStart.value) {
                inputEnd.value = nthWorkDayFrom(inputStart.value, BLOCK_LEAVE_HARI) || '';
            }
        }

        function scrollTo(el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function clearRadios(name) {
            form.querySelectorAll(`input[name="${name}"]`).forEach(r => r.checked = false);
        }

        function potongKuota() {
            const k = checked('kategori');
            return !!k && kategoriPotongKuota.includes(k.value);
        }

        function onJenisChange() {
            const jenis = checked('jenis_pengajuan')?.value;
            clearRadios('kategori');
            clearRadios('jenis_absen');

            form.querySelectorAll('.kategori-item').forEach(el => el.hidden = el.dataset.jenis !== jenis);
            kategoriJenisLabel.textContent = jenis ? '· ' + jenis : '';
            stepKategori.hidden = !jenis;
            stepAbsen.hidden = true;
            stepDetail.hidden = true;
            if (jenis) scrollTo(stepKategori);
        }

        function onKategoriChange() {
            const jenis = checked('jenis_pengajuan')?.value;
            const kategori = checked('kategori')?.value;
            clearRadios('jenis_absen');

            const items = [...form.querySelectorAll('.absen-item')];
            items.forEach(el => el.hidden = !(el.dataset.jenis === jenis && el.dataset.kategori === kategori));
            stepAbsen.hidden = !kategori;
            stepDetail.hidden = true;

            // Jika hanya ada satu jenis absen, pilih otomatis
            const visible = items.filter(el => !el.hidden);
            if (visible.length === 1) {
                visible[0].querySelector('input').checked = true;
                onAbsenChange();
                return;
            }
            if (kategori) scrollTo(stepAbsen);
        }

        function onAbsenChange() {
            const jenis = checked('jenis_pengajuan')?.value;
            const absen = checked('jenis_absen')?.value;
            stepDetail.hidden = !absen;
            if (!absen) return;

            summaryChip.textContent = `${jenis} · ${checked('kategori').value} · ${absen}`;
            btnText.textContent = `Kirim Pengajuan ${jenis}`;
            quotaHint.hidden = !potongKuota();
            applyAbsenRules();
            calculateWorkDays();
            scrollTo(stepDetail);
        }

        function calculateWorkDays() {
            const startVal = inputStart.value;
            const endVal = inputEnd.value;
            rangeHasHoliday = false;

            if (!startVal || !endVal) {
                display.className = 'days-info text-muted';
                display.innerHTML = 'Pilih tanggal mulai & selesai untuk menghitung hari kerja.';
                return;
            }

            const startDate = parseIso(startVal);
            const endDate = parseIso(endVal);

            if (endDate < startDate) {
                display.className = 'days-info text-danger';
                display.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> Tanggal selesai tidak boleh sebelum tanggal mulai.';
                return;
            }

            const cur = new Date(startDate);
            const liburDalamRentang = [];
            let count = 0;
            while (cur <= endDate) {
                if (isWorkDay(cur)) count++;
                else if (hariLibur[toIso(cur)]) liburDalamRentang.push(`${fmt(cur)} (${hariLibur[toIso(cur)]})`);
                cur.setDate(cur.getDate() + 1);
            }

            if (liburDalamRentang.length) {
                rangeHasHoliday = true;
                display.className = 'days-info text-danger';
                display.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i> Rentang cuti tidak boleh mencakup tanggal merah: <strong>${liburDalamRentang.join(', ')}</strong>. Pisahkan pengajuan sebelum dan sesudah tanggal tersebut.`;
                return;
            }

            if (count === 0) {
                display.className = 'days-info text-warning';
                display.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i> Rentang hanya berisi Sabtu/Minggu (0 hari kerja).';
                return;
            }

            let text = `<i class="bi bi-calendar-check me-1"></i> <strong>${count} hari kerja</strong> <span class="text-muted">(Sabtu, Minggu & tanggal merah tidak dihitung)</span>`;
            if (liburDalamRentang.length) {
                text += `<div class="text-muted mt-1"><i class="bi bi-calendar-x me-1"></i> Tanggal merah: ${liburDalamRentang.join(', ')}</div>`;
            }
            display.className = 'days-info text-primary';

            if (absenValue() === BLOCK_LEAVE) {
                if (!isWorkDay(startDate)) {
                    display.className = 'days-info text-danger';
                    text += `<div class="fw-semibold mt-1">Block Leave harus dimulai pada hari kerja.</div>`;
                } else if (count !== BLOCK_LEAVE_HARI) {
                    display.className = 'days-info text-danger';
                    text += `<div class="fw-semibold mt-1">Block Leave wajib tepat ${BLOCK_LEAVE_HARI} hari kerja.</div>`;
                }
            }

            if (potongKuota()) {
                if (count > userSisa) {
                    display.className = 'days-info text-danger';
                    text += `<div class="fw-semibold mt-1">Melebihi sisa kuota Anda (${userSisa} hari).</div>`;
                } else {
                    text += `<div class="text-success mt-1">Sisa kuota setelah disetujui: ${userSisa - count} hari.</div>`;
                }
            }
            display.innerHTML = text;
        }

        form.querySelectorAll('input[name="jenis_pengajuan"]').forEach(r => r.addEventListener('change', onJenisChange));
        form.querySelectorAll('input[name="kategori"]').forEach(r => r.addEventListener('change', onKategoriChange));
        form.querySelectorAll('input[name="jenis_absen"]').forEach(r => r.addEventListener('change', onAbsenChange));

        inputStart.addEventListener('change', function () {
            if (rejectIfHoliday(this, 'mulai')) return;

            inputEnd.min = this.value;
            if (absenValue() === BLOCK_LEAVE) {
                inputEnd.value = this.value ? (nthWorkDayFrom(this.value, BLOCK_LEAVE_HARI) || '') : '';
            } else if (!inputEnd.value || inputEnd.value < this.value) {
                inputEnd.value = this.value;
            }
            calculateWorkDays();
        });
        inputEnd.addEventListener('change', function () {
            if (rejectIfHoliday(this, 'selesai')) return;

            calculateWorkDays();
        });

        // Pulihkan tampilan setelah validasi gagal (old input)
        if (checked('jenis_absen')) {
            const jenis = checked('jenis_pengajuan').value;
            summaryChip.textContent = `${jenis} · ${checked('kategori').value} · ${checked('jenis_absen').value}`;
            btnText.textContent = `Kirim Pengajuan ${jenis}`;
            quotaHint.hidden = !potongKuota();
            applyAbsenRules();
            calculateWorkDays();
        }

        form.addEventListener('submit', function (e) {
            if (!checked('jenis_absen')) {
                e.preventDefault();
                alert('Lengkapi pilihan jenis, kategori, dan jenis absen terlebih dahulu.');
                return;
            }
            if (rangeHasHoliday) {
                e.preventDefault();
                alert('Rentang cuti tidak boleh mencakup tanggal merah. Silakan pisahkan pengajuan sebelum dan sesudah tanggal tersebut.');
                return;
            }
            if (!form.reportValidity()) {
                e.preventDefault();
                return;
            }
            const btn = document.getElementById('btnKirim');
            btn.disabled = true;
            btnText.textContent = 'Mengirim...';
        });
    });
</script>
@endpush
