@extends('layouts.portal')

@section('title', 'Profil Pegawai')

@push('styles')
<style>
    .profile-hero {
        text-align: center;
        padding: 24px 16px;
    }

    .profile-avatar-large {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0b192c 0%, #1e3a8a 100%);
        color: #f59e0b;
        font-size: 28px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        box-shadow: 0 4px 14px rgba(11, 25, 44, 0.2);
        border: 3px solid #ffffff;
        overflow: hidden;
    }

    .profile-avatar-large img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-wrap {
        position: relative;
        display: inline-block;
        cursor: pointer;
        margin-bottom: 4px;
    }

    .avatar-wrap .profile-avatar-large {
        width: 92px;
        height: 92px;
        margin-bottom: 0;
    }

    /* Overlay loading saat foto sedang diunggah */
    .avatar-wrap.is-uploading { pointer-events: none; }

    .avatar-wrap.is-uploading::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 92px;
        height: 92px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.55) center / 30px no-repeat;
        border: 3px solid transparent;
        border-top-color: #2563eb;
        box-sizing: border-box;
        animation: avatar-spin .8s linear infinite;
    }

    @keyframes avatar-spin { to { transform: rotate(360deg); } }

    .avatar-camera {
        position: absolute;
        right: -2px;
        bottom: 0;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #2563eb;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        border: 3px solid #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    }

    .info-tile {
        padding: 12px 14px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid var(--portal-border);
        margin-bottom: 8px;
    }

    .info-tile .label {
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .info-tile .value {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin-top: 2px;
    }
</style>
@endpush

@section('content')
<!-- Profile Hero -->
<div class="portal-card profile-hero mb-3">
    <form action="{{ route('portal.profil.foto') }}" method="POST" enctype="multipart/form-data" id="fotoForm">
        @csrf
        <label for="fotoInput" class="avatar-wrap" title="Ganti foto profil">
            <div class="profile-avatar-large" id="avatarPreview">
                @if($user->foto_url)
                    <img src="{{ $user->foto_url }}" alt="Foto profil {{ $user->name }}">
                @else
                    {{ $user->initials }}
                @endif
            </div>
            <span class="avatar-camera"><i class="bi bi-camera-fill"></i></span>
        </label>
        <input type="file" name="foto" id="fotoInput" accept="image/jpeg,image/png,image/webp" hidden>
    </form>

    @error('foto')
        <div class="text-danger mb-2" style="font-size: 12px;">{{ $message }}</div>
    @enderror

    @if($user->foto_url)
        <form action="{{ route('portal.profil.foto.hapus') }}" method="POST" class="mb-2"
              onsubmit="return confirm('Hapus foto profil?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-link p-0 text-muted text-decoration-none" style="font-size: 12px;">
                <i class="bi bi-trash3 me-1"></i>Hapus foto
            </button>
        </form>
    @else
        <div class="text-muted mb-2" style="font-size: 12px;">Ketuk untuk menambah foto</div>
    @endif
    <h4 class="fw-bold text-dark mb-1" style="font-size: 18px;">{{ $user->name }}</h4>
    <div class="text-muted small mt-2">
        NIP: <strong>{{ $user->nip }}</strong> • {{ $user->divisi }}
    </div>
</div>

<!-- Profile Info (Read-only Bank Metadata) -->
<div class="portal-card mb-3">
    <div class="portal-card-header mb-2">
        <h5 class="portal-card-title">Informasi Akun Pegawai</h5>
    </div>

    <div class="row g-2">
        <div class="col-12 col-sm-6">
            <div class="info-tile">
                <div class="label">NIP / ID Pegawai</div>
                <div class="value">{{ $user->nip }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-6">
            <div class="info-tile">
                <div class="label">Email Resmi Bank</div>
                <div class="value">{{ $user->email }}</div>
            </div>
        </div>
        <div class="col-6">
            <div class="info-tile">
                <div class="label">Divisi</div>
                <div class="value">{{ $user->divisi }}</div>
            </div>
        </div>
        <div class="col-6">
            <div class="info-tile">
                <div class="label">Jabatan</div>
                <div class="value">{{ $user->jabatan }}</div>
            </div>
        </div>
        <div class="col-6">
            <div class="info-tile">
                <div class="label">Total Kuota Cuti</div>
                <div class="value">{{ $user->kuota_cuti }} Hari</div>
            </div>
        </div>
        <div class="col-6">
            <div class="info-tile">
                <div class="label">Sisa Kuota Cuti</div>
                <div class="value text-success">{{ $user->sisa_cuti }} Hari</div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Allowed Profile Form (Nama & Password) -->
<div class="portal-card mb-3">
    <div class="portal-card-header mb-2">
        <h5 class="portal-card-title">Perbarui Informasi Kontak & Keamanan</h5>
    </div>

    <form action="{{ route('portal.profil.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label small fw-semibold text-dark">Nama Lengkap</label>
            <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $user->name) }}" required style="border-radius: 10px; padding: 9px 12px;">
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-dark">Email</label>
            <input type="email" class="form-control form-control-sm bg-light" value="{{ $user->email }}" readonly style="border-radius: 10px; padding: 9px 12px;">
            <div class="form-text" style="font-size: 11px;">Email dipakai untuk login dan verifikasi. Hubungi Super Admin bila perlu diganti.</div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-dark">Ganti Password (Opsional)</label>
            <input type="password" name="password" class="form-control form-control-sm" placeholder="Kosongkan jika tidak ingin mengubah password" style="border-radius: 10px; padding: 9px 12px;">
            <div class="form-text" style="font-size: 11px;">Minimal 6 karakter untuk menjaga keamanan akun perbankan.</div>
        </div>

        <div class="alert alert-light border small text-muted p-2 mb-3" style="font-size: 11px; border-radius: 8px;">
            <i class="bi bi-info-circle me-1 text-primary"></i> Role, hak akses, NIP, dan alokasi kuota cuti dikelola terpusat oleh Super Admin Human Capital.
        </div>

        <button type="submit" class="btn btn-portal-primary w-100 py-2">
            Simpan Perubahan Profil
        </button>
    </form>
</div>

<!-- Logout Card -->
<div class="portal-card">
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-outline-danger w-100 py-2 d-flex align-items-center justify-content-center gap-2" style="border-radius: 12px;">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar dari Akun (Logout)</span>
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('fotoForm');
        const input = document.getElementById('fotoInput');
        const preview = document.getElementById('avatarPreview');
        const wrap = form.querySelector('.avatar-wrap');
        const MAX = 2 * 1024 * 1024;
        const TIPE = ['image/jpeg', 'image/png', 'image/webp'];

        // Langsung unggah setelah foto dipilih (tanpa tombol Simpan/Batal)
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            if (!TIPE.includes(file.type)) {
                alert('Format foto harus JPG, PNG, atau WEBP.');
                this.value = '';
                return;
            }
            if (file.size > MAX) {
                alert('Ukuran foto maksimal 2 MB. Silakan pilih foto lain.');
                this.value = '';
                return;
            }

            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Foto profil baru';
            preview.replaceChildren(img);

            wrap.classList.add('is-uploading');
            form.submit();
        });
    });
</script>
@endpush

