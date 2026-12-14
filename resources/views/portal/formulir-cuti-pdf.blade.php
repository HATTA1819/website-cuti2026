@php
    $tgl = fn ($date) => $date ? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d F Y') : '';
    $f = fn (string $key, string $default = '') => $leave->formulir($key, $default);

    $lamaCuti = $leave->jumlah_hari.' hk / mulai '.$tgl($leave->tanggal_mulai).' s.d. '.$tgl($leave->tanggal_selesai);
    $keteranganLain = $f('keterangan_lain', $leave->jenis_absen ?? '');
    $jenisCuti = $leave->kategori ?? $leave->jenis_cuti;
    $judul = 'FORMULIR PERMOHONAN '.strtoupper($jenisCuti);
    $titik = '.....................................';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }} - {{ $leave->request_code }}</title>
    <style>
        @page { margin: 1.4cm 1.8cm 1.4cm 1.8cm; }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            color: #000;
            line-height: 1.25;
        }

        .lampiran { text-align: right; font-size: 9.5pt; margin-bottom: 22px; }
        .lampiran div { margin-bottom: 1px; }

        h1 {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            margin: 0 0 4px 0;
        }

        .section-title {
            font-weight: bold;
            margin: 12px 0 0 0;
            font-size: 9.5pt;
        }

        table.grid {
            width: 100%;
            border-collapse: collapse;
        }

        table.grid td {
            border: 1px solid #000;
            padding: 1px 5px;
            vertical-align: top;
        }

        table.grid td.label { width: 50%; }

        table.sign {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }

        table.sign td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0;
        }

        .sign-space { height: 58px; }
        .sign-name { text-decoration: underline; }

        .catatan-box {
            border: 1px solid #000;
            height: 26px;
            margin-top: 2px;
        }

        .catatan { margin-top: 12px; font-size: 9.5pt; }
        .catatan ol { margin: 0; padding-left: 16px; }
        .catatan ol li { margin-bottom: 2px; }
        .catatan .sub { margin: 2px 0 0 12px; padding: 0; list-style: none; }
        .catatan .sub li { margin-bottom: 1px; }

        .meta {
            position: fixed;
            bottom: -0.8cm;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #888;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="lampiran">
        <div>Lampiran 7 SE No. 021/PSL/CHC.HRS/2004</div>
        <div>Tanggal 29 Oktober 2004</div>
    </div>

    <h1>{{ $judul }}</h1>

    {{-- Data Pegawai (otomatis dari akun) --}}
    <div class="section-title">Data Pegawai</div>
    <table class="grid">
        <tr><td class="label">Nama Lengkap</td><td>{{ $leave->nama_pegawai }}</td></tr>
        <tr><td class="label">NIP</td><td>{{ $leave->nip }}</td></tr>
        <tr><td class="label">Divisi/Bagian/Unit Kerja</td><td>{{ $leave->divisi }}</td></tr>
        <tr><td class="label">Mulai Dinas</td><td>{{ $tgl($f('mulai_dinas')) }}</td></tr>
    </table>

    {{-- Keterangan Cuti --}}
    <div class="section-title">Keterangan Cuti</div>
    <table class="grid">
        <tr><td class="label">Jenis Cuti Yang Diminta</td><td>{{ $jenisCuti }}</td></tr>
        <tr><td class="label">Lama Cuti/mulai tanggal s/d tanggal</td><td>{{ $lamaCuti }}</td></tr>
        <tr><td class="label">Alamat lengkap &amp; telepon selama cuti</td><td>{!! nl2br(e($f('alamat_cuti'))) !!}</td></tr>
        <tr><td class="label">Keterangan lain dari pemohon</td><td>{{ $keteranganLain }}</td></tr>
    </table>

    {{-- Pengganti --}}
    <div class="section-title">Selama Cuti Tugas Digantikan Oleh</div>
    <table class="grid">
        <tr>
            <td style="width: 25%;">Nama</td>
            <td style="width: 25%;">1. {{ $f('pengganti_1') }}</td>
            <td style="width: 25%;">Nama</td>
            <td style="width: 25%;">2. {{ $f('pengganti_2') }}</td>
        </tr>
        <tr>
            <td>Tanda Tangan</td>
            <td style="height: 26px;">1.</td>
            <td>Tanda Tangan</td>
            <td>2.</td>
        </tr>
    </table>

    {{-- Tunjangan Cuti --}}
    <div class="section-title">Tunjangan Cuti</div>
    <table class="grid">
        <tr><td class="label">Jenis Cuti</td><td>{{ $jenisCuti }}</td></tr>
        <tr><td class="label">No.Rekening</td><td>{{ $f('no_rekening', '-') }}</td></tr>
        <tr><td class="label">Keterangan lain :</td><td>{{ $keteranganLain }}</td></tr>
    </table>

    {{-- Tanda tangan --}}
    <table class="sign">
        <tr>
            <td>
                Mengetahui<br>
                Kepala Unit Kerja
                <div class="sign-space"></div>
                <span class="sign-name">{{ $f('kepala_unit_nama', $titik) }}</span><br>
                {{ $f('kepala_unit_jabatan') }}
            </td>
            <td>
                {{ $f('kota', '..............') }}, {{ $tgl($leave->created_at) }}<br>
                Tanda tangan Pemohon
                <div class="sign-space"></div>
                {{ $leave->nama_pegawai }}
            </td>
        </tr>
    </table>

    <table class="sign" style="margin-top: 14px;">
        <tr>
            <td style="width: 100%;">
                Menyetujui
                <div class="sign-space"></div>
                <span class="sign-name">{{ $f('penyetuju_nama', $titik) }}</span><br>
                {{ $f('penyetuju_jabatan') }}
            </td>
        </tr>
    </table>

    {{-- Catatan petugas --}}
    <div class="section-title" style="margin-top: 16px;">Catatan dari petugas Bag. Administrasi Personalia</div>
    <div class="catatan-box"></div>

    <div class="catatan">
        CATATAN :<br>
        <strong>Perhatikan</strong> &nbsp;&nbsp;&nbsp;&nbsp;:
        <ol>
            <li>Surat permohonan harus diajukan 7 **) hari sebelum dimulai tanggal cuti.</li>
            <li>
                Sebelum ada persetujuan tidak boleh meninggalkan (mendahului) berangkat cuti, kecuali cuti sakit atau keterangan dokter. **)
                <ul class="sub">
                    <li>a.&nbsp; 7 hari (untuk cuti tahunan bagi pegawai yang diputus setempat misal pegawai cabang/kantor pusat</li>
                    <li>b.&nbsp; 14 hari (untuk cuti tahunan bagi kepada divisi/bagian yang permohonan diputus oleh Direksi)</li>
                    <li>c.&nbsp; 1 bulan (untuk cuti besar seluruh pegawai)</li>
                </ul>
            </li>
        </ol>
    </div>

    <div class="meta">No. Pengajuan: {{ $leave->request_code }}</div>
</body>
</html>
