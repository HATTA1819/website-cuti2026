<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('app:bootstrap-default-accounts')]
#[Description('Buat akun demo awal (Super Admin, Admin 1, Pegawai) hanya jika tabel users masih kosong')]
class BootstrapDefaultAccounts extends Command
{
    public function handle(): int
    {
        if (User::count() > 0) {
            $this->info('Tabel users sudah berisi data, tidak ada akun yang dibuat.');

            return self::SUCCESS;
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

            $this->info("Akun dibuat: {$account['nip']} ({$account['name']})");
        }

        $this->info('Selesai. Password default untuk semua akun: password. Segera ganti setelah login pertama.');

        return self::SUCCESS;
    }
}
