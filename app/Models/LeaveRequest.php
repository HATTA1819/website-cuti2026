<?php

namespace App\Models;

use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_code',
        'user_id',
        'nip',
        'nama_pegawai',
        'divisi',
        'jenis_pengajuan',
        'kategori',
        'kode_absen',
        'jenis_absen',
        'jenis_cuti',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan',
        'pengganti',
        'data_formulir',
        'status',
        'disetujui_oleh',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_hari' => 'integer',
            'kode_absen' => 'integer',
            'data_formulir' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LeaveHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Calculate working days between two dates (excluding Saturday, Sunday and tanggal merah).
     */
    public static function countWorkDays(string|Carbon $startDate, string|Carbon $endDate): int
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($start->gt($end)) {
            return 0;
        }

        $workDays = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            if (HariLibur::isWorkDay($current)) {
                $workDays++;
            }
            $current->addDay();
        }

        return $workDays;
    }

    /**
     * Check if a proposed date range overlaps with any active (Pending or Disetujui) leave.
     * Overlap rule: max(start1, start2) <= min(end1, end2)
     */
    public static function findConflictingLeaves(string $startDate, string $endDate, ?int $excludeId = null, ?int $currentUserId = null)
    {
        $start = Carbon::parse($startDate)->format('Y-m-d');
        $end = Carbon::parse($endDate)->format('Y-m-d');

        $query = static::whereIn('status', ['Pending', 'Disetujui'])
            ->where(function ($q) use ($start, $end) {
                $q->whereDate('tanggal_mulai', '<=', $end)
                    ->whereDate('tanggal_selesai', '>=', $start);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get();
    }

    /**
     * Detail jenis absen, mis. "18 · Sakit Dengan Surat Dokter". Kosong untuk data lama.
     */
    public function getJenisAbsenLabelAttribute(): ?string
    {
        if (! $this->jenis_absen) {
            return null;
        }

        return $this->kode_absen ? "{$this->kode_absen} · {$this->jenis_absen}" : $this->jenis_absen;
    }

    /**
     * Formulir Permohonan Cuti (PDF) tersedia untuk semua pengajuan berjenis Cuti.
     */
    public function punyaFormulirCuti(): bool
    {
        return $this->jenis_pengajuan === 'Cuti';
    }

    public function formulir(string $key, ?string $default = null): ?string
    {
        $value = $this->data_formulir[$key] ?? null;

        return filled($value) ? (string) $value : $default;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'Disetujui' => 'success',
            'Pending' => 'warning',
            'Ditolak' => 'danger',
            'Dibatalkan' => 'secondary',
            default => 'primary',
        };
    }
}
