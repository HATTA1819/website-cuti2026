<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Buat akun demo awal (Super Admin, Admin 1, Pegawai) hanya jika tabel users
     * masih kosong, supaya deploy pertama di server baru punya akun untuk login
     * tanpa perlu akses terminal/seeder manual.
     */
    public function up(): void
    {
        if (User::count() > 0) {
            return;
        }

        $accounts = [
            [
                'name' => 'Super Admin HRD',
                'email' => 'superadmin@bank.co.id',
                'nip' => 'SA001',
                'role' => 'superadmin',
                'jabatan' => 'Head of Human Capital',
                'divisi' => 'Human Capital & General Affair',
                'telepon' => '081122334455',
            ],
            [
                'name' => 'Ahmad Fauzi (Verifikator)',
                'email' => 'admin1@bank.co.id',
                'nip' => 'AD001',
                'role' => 'admin1',
                'jabatan' => 'Supervisor Operasional & HC',
                'divisi' => 'Operasional Cabang',
                'telepon' => '081233445566',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'pegawai1@bank.co.id',
                'nip' => 'PG001',
                'role' => 'pegawai',
                'jabatan' => 'Teller Layanan Nasabah',
                'divisi' => 'Pelayanan Nasabah',
                'telepon' => '081344556677',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'pegawai2@bank.co.id',
                'nip' => 'PG002',
                'role' => 'pegawai',
                'jabatan' => 'Customer Service Representative',
                'divisi' => 'Pelayanan Nasabah',
                'telepon' => '081455667788',
            ],
            [
                'name' => 'Rian Pratama',
                'email' => 'pegawai3@bank.co.id',
                'nip' => 'PG003',
                'role' => 'pegawai',
                'jabatan' => 'Back Office Settlement',
                'divisi' => 'Operasional Kliring & Kas',
                'telepon' => '081566778899',
            ],
        ];

        foreach ($accounts as $account) {
            User::create($account + [
                'password' => Hash::make('password'),
                'kuota_cuti' => 14,
                'cuti_terpakai' => 0,
                'sisa_cuti' => 14,
                'status_aktif' => true,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        User::whereIn('nip', ['SA001', 'AD001', 'PG001', 'PG002', 'PG003'])->delete();
    }
};
