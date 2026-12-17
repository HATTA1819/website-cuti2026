@extends('layouts.app')

@section('title', 'Manajemen Akun & Role')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1" style="color: #0f172a; font-size: 22px;">Manajemen Akun & Role</h3>
        <p class="text-muted mb-0" style="font-size: 13.5px;">
            Kelola hak akses pengguna internal bank: Super Admin, Admin 1 (Verifikator), dan Pegawai.
        </p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#importUserModal">
            <i class="bi bi-upload"></i>
            <span>Impor CSV</span>
        </button>
        <button type="button" class="btn btn-bank-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus-fill"></i>
            <span>Tambah Akun Baru</span>
        </button>
    </div>
</div>

<!-- Modal Impor Akun Pegawai (CSV) -->
<div class="modal fade text-start" id="importUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('superadmin.users.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Impor Akun Pegawai dari CSV</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Kolom yang dibutuhkan: <strong>NIP, Role, Nama, Password, Divisi, Jabatan, Kuota Cuti</strong>.
                        Role harus salah satu dari: pegawai, admin1, superadmin. NIP yang sudah terdaftar akan dilewati.
                    </p>
                    <a href="{{ route('superadmin.users.import_template') }}" class="small mb-3 d-inline-block">
                        <i class="bi bi-download"></i> Unduh contoh template CSV
                    </a>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">File CSV <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control form-control-sm" accept=".csv,text/csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-bank-primary">Impor Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Filter Tabs & Search Card -->
<div class="card-bank mb-4">
    <div class="card-bank-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md-8">
                <ul class="nav nav-pills gap-1">
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $role === 'all' ? 'active bg-dark' : 'text-dark' }}" 
                           href="{{ route('superadmin.users', ['role' => 'all', 'search' => $search]) }}">
                            Semua <span class="badge bg-secondary ms-1">{{ $roleCounts['all'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $role === 'pegawai' ? 'active bg-primary' : 'text-dark' }}" 
                           href="{{ route('superadmin.users', ['role' => 'pegawai', 'search' => $search]) }}">
                            Pegawai <span class="badge bg-light text-dark border ms-1">{{ $roleCounts['pegawai'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $role === 'admin1' ? 'active bg-info text-dark fw-bold' : 'text-dark' }}" 
                           href="{{ route('superadmin.users', ['role' => 'admin1', 'search' => $search]) }}">
                            Admin 1 <span class="badge bg-dark ms-1">{{ $roleCounts['admin1'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small {{ $role === 'superadmin' ? 'active bg-warning text-dark fw-bold' : 'text-dark' }}" 
                           href="{{ route('superadmin.users', ['role' => 'superadmin', 'search' => $search]) }}">
                            Super Admin <span class="badge bg-dark ms-1">{{ $roleCounts['superadmin'] }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-12 col-md-4">
                <form action="{{ route('superadmin.users') }}" method="GET" class="d-flex gap-2">
                    <input type="hidden" name="role" value="{{ $role }}">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama, NIP..." value="{{ $search }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                    <select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach([10, 20, 50, 100] as $option)
                            <option value="{{ $option }}" {{ $perPage === $option ? 'selected' : '' }}>{{ $option }} data</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Users Table Card -->
<div class="card-bank mb-4">
    <div class="table-responsive">
        <table class="table-bank">
            <thead>
                <tr>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Role & Hak Akses</th>
                    <th>Divisi / Jabatan</th>
                    <th>Kuota / Terpakai / Sisa</th>
                    <th>Status</th>
                    <th class="text-end">Aksi Pengelolaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td>
                            <span class="fw-bold text-dark">{{ $u->nip ?? 'PG-'.$u->id }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $u->name }}</div>
                        </td>
                        <td>
                            @if($u->role === 'superadmin')
                                <span class="badge bg-warning text-dark border"><i class="bi bi-shield-fill-check me-1"></i>Super Admin</span>
                            @elseif($u->role === 'admin1')
                                <span class="badge bg-info text-dark border"><i class="bi bi-person-check-fill me-1"></i>Admin 1</span>
                            @else
                                <span class="badge bg-light text-secondary border"><i class="bi bi-person me-1"></i>Pegawai</span>
                            @endif
                        </td>
                        <td>
                            <div class="text-dark">{{ $u->divisi }}</div>
                            <div class="small text-muted">{{ $u->jabatan }}</div>
                        </td>
                        <td>
                            <div class="small">
                                <span title="Kuota Total">{{ $u->kuota_cuti }} kuota</span> / 
                                <span class="text-primary" title="Cuti Terpakai">{{ $u->cuti_terpakai }} terpakai</span> / 
                                <span class="fw-bold text-success" title="Sisa Cuti">{{ $u->sisa_cuti }} sisa</span>
                            </div>
                        </td>
                        <td>
                            @if($u->status_aktif)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Aktif</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <!-- Edit Button -->
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2" style="font-size: 11.5px;"
                                        data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}" title="Edit Data">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>

                                <!-- Reset Password Button -->
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2" style="font-size: 11.5px;"
                                        data-bs-toggle="modal" data-bs-target="#resetPasswordModal{{ $u->id }}" title="Reset Password">
                                    <i class="bi bi-key"></i>
                                </button>

                                <!-- Delete Button (prevent self-delete) -->
                                @if($u->id !== Auth::id())
                                    <form action="{{ route('superadmin.users.delete', $u->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $u->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size: 11.5px;" title="Hapus Akun">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <!-- Modal Edit User -->
                            <div class="modal fade text-start" id="editUserModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <form action="{{ route('superadmin.users.update', $u->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold">Edit Akun: {{ $u->name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">NIP <span class="text-danger">*</span></label>
                                                        <input type="text" name="nip" class="form-control form-control-sm" value="{{ $u->nip }}" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Role / Hak Akses <span class="text-danger">*</span></label>
                                                        <select name="role" class="form-select form-select-sm" required>
                                                            <option value="pegawai" {{ $u->role === 'pegawai' ? 'selected' : '' }}>Pegawai</option>
                                                            <option value="admin1" {{ $u->role === 'admin1' ? 'selected' : '' }}>Admin 1 (Verifikator)</option>
                                                            <option value="superadmin" {{ $u->role === 'superadmin' ? 'selected' : '' }}>Super Admin</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $u->name }}" required>
                                                </div>

                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Divisi</label>
                                                        <input type="text" name="divisi" class="form-control form-control-sm" value="{{ $u->divisi }}">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Jabatan</label>
                                                        <input type="text" name="jabatan" class="form-control form-control-sm" value="{{ $u->jabatan }}">
                                                    </div>
                                                </div>

                                                <div class="row g-2 mb-3">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Kuota Cuti (Hari) <span class="text-danger">*</span></label>
                                                        <input type="number" name="kuota_cuti" class="form-control form-control-sm" value="{{ $u->kuota_cuti }}" min="0" max="50" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Status Akun</label>
                                                        <div class="form-check form-switch mt-1">
                                                            <input class="form-check-input" type="checkbox" name="status_aktif" value="1" id="statusAktif{{ $u->id }}" {{ $u->status_aktif ? 'checked' : '' }}>
                                                            <label class="form-check-label small" for="statusAktif{{ $u->id }}">Akun Aktif</label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Ganti Password (Kosongkan jika tidak diubah)</label>
                                                    <input type="password" name="password" class="form-control form-control-sm" placeholder="••••••••">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-sm btn-bank-primary">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Reset Password -->
                            <div class="modal fade text-start" id="resetPasswordModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <form action="{{ route('superadmin.users.reset_password', $u->id) }}" method="POST">
                                            @csrf
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold">Reset Password: {{ $u->name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="small text-muted mb-3">
                                                    Masukkan password baru untuk pengguna <strong>{{ $u->name }}</strong> (NIP {{ $u->nip }}).
                                                </p>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                                                    <input type="password" name="new_password" class="form-control form-control-sm" placeholder="Minimal 6 karakter" required minlength="6">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-sm btn-bank-primary">Reset Password</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-people fs-3 d-block mb-1"></i>
                            Tidak ada akun yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="card-bank-footer p-3 border-top">
            {{ $users->links() }}
        </div>
    @endif
</div>

<!-- Modal Tambah Akun Baru -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('superadmin.users.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="bi bi-person-plus-fill me-1 text-primary"></i> Tambah Akun Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">NIP Pegawai <span class="text-danger">*</span></label>
                            <input type="text" name="nip" class="form-control form-control-sm" placeholder="cth: PG004" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="pegawai" selected>Pegawai</option>
                                <option value="admin1">Admin 1 (Verifikator)</option>
                                <option value="superadmin">Super Admin</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama lengkap pegawai" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Password Awal <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Divisi</label>
                            <input type="text" name="divisi" class="form-control form-control-sm" placeholder="cth: Pelayanan Nasabah">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="jabatan" class="form-control form-control-sm" placeholder="cth: Customer Service">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kuota Cuti Tahunan (Hari) <span class="text-danger">*</span></label>
                        <input type="number" name="kuota_cuti" class="form-control form-control-sm" value="{{ \App\Models\SystemSetting::get('default_annual_leave', 14) }}" min="0" max="50" required>
                    </div>

                    <div class="p-2 bg-light rounded text-muted small mt-2">
                        <i class="bi bi-info-circle me-1 text-primary"></i> Data akun otomatis tersimpan di database internal bank.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-bank-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

