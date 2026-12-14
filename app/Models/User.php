<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'nip',
        'role',
        'jabatan',
        'divisi',
        'telepon',
        'foto_profil',
        'kuota_cuti',
        'cuti_terpakai',
        'sisa_cuti',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'kuota_cuti' => 'integer',
            'cuti_terpakai' => 'integer',
            'sisa_cuti' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin1(): bool
    {
        return $this->role === 'admin1';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin1', 'superadmin'], true);
    }

    public function isPegawai(): bool
    {
        return $this->role === 'pegawai';
    }

    public function getRoleBadgeAttribute(): string
    {
        return match ($this->role) {
            'superadmin' => 'Super Admin',
            'admin1' => 'Admin Verifikator',
            default => 'Pegawai',
        };
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(substr($w, 0, 1));
        }

        return $initials ?: 'BK';
    }

    /**
     * URL foto profil (disk public), atau null bila pegawai belum mengunggah foto.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto_profil || ! Storage::disk('public')->exists($this->foto_profil)) {
            return null;
        }

        // asset() mengikuti host yang sedang diakses (bukan APP_URL), aman untuk akses dari HP
        return asset('storage/'.$this->foto_profil).'?v='.$this->updated_at?->timestamp;
    }
}
