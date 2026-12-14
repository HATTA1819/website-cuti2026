@extends('layouts.app')

@section('title', 'Data Pegawai Bank')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Data Pegawai Bank</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">
            Daftar seluruh pegawai bank, status akun, akumulasi cuti terpakai, dan sisa kuota tahunan.
        </p>
    </div>
    @if(Auth::user()->isSuperAdmin())
        <a href="{{ route('superadmin.users') }}" class="btn btn-bank-primary d-flex align-items-center gap-2">
            <i class="bi bi-person-plus-fill"></i>
            <span>Kelola Akun & Role</span>
        </a>
    @endif
</div>

<!-- Search & Divisi Filter -->
<div class="card-bank mb-4">
    <div class="card-bank-body py-3">
        <form action="{{ route('admin.pegawai') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama, NIP, email..." value="{{ $search }}">
                </div>
            </div>

            <div class="col-12 col-md-4">
                <select name="divisi" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Divisi</option>
                    @foreach($divisiList as $div)
                        <option value="{{ $div }}" {{ $divisi === $div ? 'selected' : '' }}>{{ $div }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-auto ms-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                @if($search || $divisi)
                    <a href="{{ route('admin.pegawai') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Employees Table Card -->
<div class="card-bank mb-4">
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>NIP</th>
                    <th>Nama & Email</th>
                    <th>Divisi & Jabatan</th>
                    <th>Role</th>
                    <th>Kuota</th>
                    <th>Terpakai</th>
                    <th>Sisa Cuti</th>
                    <th>Status</th>
                    <th class="text-end">Riwayat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                    <tr>
                        <td>
                            <span class="fw-bold text-dark">{{ $emp->nip ?? 'PG-'.$emp->id }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $emp->name }}</div>
                            <div class="small text-muted">{{ $emp->email }}</div>
                        </td>
                        <td>
                            <div class="text-dark">{{ $emp->divisi ?? 'Operasional' }}</div>
                            <div class="small text-muted">{{ $emp->jabatan ?? 'Staf' }}</div>
                        </td>
                        <td>
                            @if($emp->role === 'superadmin')
                                <span class="badge bg-warning text-dark border">Super Admin</span>
                            @elseif($emp->role === 'admin1')
                                <span class="badge bg-info text-dark border">Admin 1</span>
                            @else
                                <span class="badge bg-light text-secondary border">Pegawai</span>
                            @endif
                        </td>
                        <td><span class="fw-medium">{{ $emp->kuota_cuti }}</span> hari</td>
                        <td><span class="fw-medium text-primary">{{ $emp->cuti_terpakai }}</span> hari</td>
                        <td>
                            <span class="fw-bold {{ $emp->sisa_cuti > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $emp->sisa_cuti }} hari
                            </span>
                        </td>
                        <td>
                            @if($emp->status_aktif)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Aktif</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-light border py-1 px-2" style="font-size: 11.5px;"
                                    data-bs-toggle="modal" data-bs-target="#empHistoryModal{{ $emp->id }}">
                                <i class="bi bi-clock-history me-1"></i> {{ $emp->cuti_terpakai }} Hari
                            </button>

                            <!-- Modal Employee Leave History -->
                            <div class="modal fade text-start" id="empHistoryModal{{ $emp->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header">
                                            <div>
                                                <h6 class="modal-title fw-bold">Riwayat Cuti: {{ $emp->name }}</h6>
                                                <div class="small text-muted">NIP: {{ $emp->nip }} • Sisa Cuti: {{ $emp->sisa_cuti }} hari</div>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-0">
                                            @php
                                                $empLeaves = \App\Models\LeaveRequest::where('user_id', $emp->id)->orderBy('id', 'desc')->get();
                                            @endphp
                                            <table class="table-bank mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Kode</th>
                                                        <th>Jenis</th>
                                                        <th>Tanggal</th>
                                                        <th>Hari</th>
                                                        <th>Status</th>
                                                        <th>Keterangan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($empLeaves as $l)
                                                        <tr>
                                                            <td><span class="fw-semibold">{{ $l->request_code }}</span></td>
                                                            <td>{{ $l->jenis_cuti }}</td>
                                                            <td>{{ $l->tanggal_mulai->format('d/m/Y') }} - {{ $l->tanggal_selesai->format('d/m/Y') }}</td>
                                                            <td><strong>{{ $l->jumlah_hari }}</strong> hari</td>
                                                            <td>
                                                                <span class="badge-status badge-{{ strtolower($l->status) }}">{{ $l->status }}</span>
                                                            </td>
                                                            <td class="small text-muted">{{ $l->alasan }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6" class="text-center py-3 text-muted">Belum ada data pengajuan cuti.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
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
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-people fs-3 d-block mb-1"></i>
                            Tidak ada data pegawai yang sesuai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($employees->hasPages())
        <div class="card-bank-footer p-3 border-top">
            {{ $employees->links() }}
        </div>
    @endif
</div>
@endsection

