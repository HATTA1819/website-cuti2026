<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kebijakan baru: kuota cuti tahunan seluruh pegawai menjadi 14 hari (sebelumnya 12).
 * Sisa cuti dihitung ulang = 14 - cuti yang sudah terpakai.
 */
return new class extends Migration
{
    private const KUOTA_BARU = 14;

    private const KUOTA_LAMA = 12;

    public function up(): void
    {
        $this->terapkan(self::KUOTA_BARU);
    }

    public function down(): void
    {
        $this->terapkan(self::KUOTA_LAMA);
    }

    private function terapkan(int $kuota): void
    {
        DB::table('users')->update([
            'kuota_cuti' => $kuota,
            'sisa_cuti' => DB::raw("CASE WHEN cuti_terpakai >= {$kuota} THEN 0 ELSE {$kuota} - cuti_terpakai END"),
        ]);

        DB::table('system_settings')->updateOrInsert(
            ['key' => 'default_annual_leave'],
            ['value' => (string) $kuota, 'updated_at' => now(), 'created_at' => now()],
        );
    }
};
