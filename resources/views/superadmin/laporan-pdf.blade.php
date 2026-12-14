<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Cuti Pegawai - {{ $bankName }}</title>
    <style>
        @page {
            margin: 1.2cm 1.2cm 1.4cm 1.2cm;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
        }

        .letterhead {
            width: 100%;
            border-bottom: 2px solid #1a3783;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .letterhead td {
            vertical-align: top;
            padding: 0;
        }

        .bank-title {
            font-size: 14pt;
            font-weight: bold;
            color: #1a3783;
            margin: 0;
        }

        .bank-sub {
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            margin-top: 2px;
        }

        .report-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }

        .meta-right {
            text-align: right;
            font-size: 8pt;
            color: #475569;
        }

        .filter-info {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            margin-bottom: 10px;
            font-size: 8pt;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .summary-table td {
            width: 33.33%;
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            background-color: #ffffff;
        }

        .summary-label {
            font-size: 7pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }

        .summary-value {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.report-table thead {
            display: table-header-group;
        }

        table.report-table tr {
            page-break-inside: avoid;
        }

        table.report-table th {
            background-color: #1a3783;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            border: 1px solid #1a3783;
            text-transform: uppercase;
        }

        table.report-table td {
            font-size: 8pt;
            padding: 5px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .muted {
            font-size: 7pt;
            color: #64748b;
        }

        .fw-bold {
            font-weight: bold;
            color: #0f172a;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 5px;
            font-size: 7pt;
            font-weight: bold;
            border-radius: 3px;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-disetujui {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-ditolak {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .status-dibatalkan {
            background-color: #e2e8f0;
            color: #475569;
        }

        .signature-wrap {
            width: 100%;
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .signature-wrap td {
            width: 50%;
            vertical-align: top;
            font-size: 8.5pt;
        }

        .sign-box {
            width: 220px;
            text-align: center;
            margin-left: auto;
        }

        .sign-space {
            height: 48px;
        }

        .footer-note {
            position: fixed;
            bottom: -0.9cm;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #64748b;
            padding-top: 3px;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td style="width: 65%;">
                <div class="bank-title">{{ strtoupper($bankName) }}</div>
                <div class="bank-sub">{{ strtoupper($branchName) }} &bull; DIVISI HUMAN CAPITAL &amp; OPERASIONAL</div>
                <div class="report-title">LAPORAN REKAPITULASI PENGAJUAN CUTI PEGAWAI</div>
            </td>
            <td class="meta-right" style="width: 35%;">
                <div><strong>Tanggal Cetak:</strong> {{ $printedAt }}</div>
                <div><strong>Dicetak Oleh:</strong> {{ $printedBy->name }} ({{ $printedBy->nip ?? '-' }})</div>
                <div><strong>Jumlah Data:</strong> {{ $reports->count() }} pengajuan</div>
            </td>
        </tr>
    </table>

    <div class="filter-info">
        <strong>Filter Laporan:</strong>
        Periode: {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : 'Awal' }}
        s.d. {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : 'Sekarang' }}
        &nbsp;|&nbsp; Status: {{ $status === 'all' ? 'Semua Status' : $status }}
        &nbsp;|&nbsp; Divisi: {{ $divisi === 'all' ? 'Semua Divisi' : $divisi }}
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total Permohonan</div>
                <div class="summary-value">{{ $totalPengajuan }} Pengajuan</div>
            </td>
            <td>
                <div class="summary-label">Total Hari Cuti Disetujui</div>
                <div class="summary-value">{{ $totalHariDisetujui }} Hari Kerja</div>
            </td>
            <td>
                <div class="summary-label">Pegawai Cuti Disetujui</div>
                <div class="summary-value">{{ $totalPegawaiCuti }} Orang</div>
            </td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 11%;">Kode</th>
                <th style="width: 15%;">NIP &amp; Pegawai</th>
                <th style="width: 12%;">Divisi</th>
                <th style="width: 10%;">Jenis Cuti</th>
                <th style="width: 13%;">Rentang Tanggal</th>
                <th style="width: 6%;" class="text-center">Hari</th>
                <th style="width: 11%;">Handover</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 10%;">Diputuskan Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $index => $item)
                @php
                    $statusClass = match ($item->status) {
                        'Pending' => 'status-pending',
                        'Disetujui' => 'status-disetujui',
                        'Ditolak' => 'status-ditolak',
                        default => 'status-dibatalkan',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="fw-bold">{{ $item->request_code }}</div>
                        <div class="muted">{{ $item->created_at->format('d/m/Y') }}</div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $item->nama_pegawai }}</div>
                        <div class="muted">NIP: {{ $item->nip }}</div>
                    </td>
                    <td>{{ $item->divisi }}</td>
                    <td>{{ $item->jenis_cuti }}</td>
                    <td>{{ $item->tanggal_mulai->format('d/m/Y') }} - {{ $item->tanggal_selesai->format('d/m/Y') }}</td>
                    <td class="text-center"><span class="fw-bold">{{ $item->jumlah_hari }}</span> hari</td>
                    <td>{{ $item->pengganti ?? '-' }}</td>
                    <td>
                        <span class="status-badge {{ $statusClass }}">{{ $item->status }}</span>
                    </td>
                    <td>
                        <div>{{ $item->disetujui_oleh ?? '-' }}</div>
                        @if($item->catatan_admin)
                            <div class="muted">{{ $item->catatan_admin }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px;">
                        Tidak ada data pengajuan cuti yang sesuai dengan filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-wrap">
        <tr>
            <td>
                <div class="muted">Dokumen ini dihasilkan otomatis dari Sistem Manajemen Cuti Pegawai {{ $bankName }}.</div>
            </td>
            <td>
                <div class="sign-box">
                    <div>Dibuat oleh,</div>
                    <div class="sign-space"></div>
                    <div style="text-decoration: underline; font-weight: bold;">{{ $printedBy->name }}</div>
                    <div class="muted">NIP. {{ $printedBy->nip ?? '-' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $bankName }} &bull; Laporan Rekapitulasi Cuti Pegawai &bull; Dicetak pada {{ $printedAt }}
    </div>
</body>
</html>
