<?php

namespace Database\Seeders;

use App\Models\LeaveHistory;
use App\Models\LeaveRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@bank.co.id'],
            [
                'name' => 'Super Admin HRD',
                'nip' => 'SA001',
                'password' => Hash::make('password'),
                'role' => 'superadmin',
                'jabatan' => 'Head of Human Capital',
                'divisi' => 'Human Capital & General Affair',
                'telepon' => '081122334455',
                'kuota_cuti' => 14,
                'cuti_terpakai' => 0,
                'sisa_cuti' => 14,
                'status_aktif' => true,
            ]
        );

        // 2. Admin 1 (Verifikator)
        $admin1 = User::updateOrCreate(
            ['email' => 'admin1@bank.co.id'],
            [
                'name' => 'Ahmad Fauzi (Verifikator)',
                'nip' => 'AD001',
                'password' => Hash::make('password'),
                'role' => 'admin1',
                'jabatan' => 'Supervisor Operasional & HC',
                'divisi' => 'Operasional Cabang',
                'telepon' => '081233445566',
                'kuota_cuti' => 14,
                'cuti_terpakai' => 2,
                'sisa_cuti' => 12,
                'status_aktif' => true,
            ]
        );

        // 3. Pegawai 1
        $pegawai1 = User::updateOrCreate(
            ['email' => 'pegawai1@bank.co.id'],
            [
                'name' => 'Budi Santoso',
                'nip' => 'PG001',
                'password' => Hash::make('password'),
                'role' => 'pegawai',
                'jabatan' => 'Teller Layanan Nasabah',
                'divisi' => 'Pelayanan Nasabah',
                'telepon' => '081344556677',
                'kuota_cuti' => 14,
                'cuti_terpakai' => 0,
                'sisa_cuti' => 14,
                'status_aktif' => true,
            ]
        );

        // 4. Pegawai 2
        $pegawai2 = User::updateOrCreate(
            ['email' => 'pegawai2@bank.co.id'],
            [
                'name' => 'Siti Rahmawati',
                'nip' => 'PG002',
                'password' => Hash::make('password'),
                'role' => 'pegawai',
                'jabatan' => 'Customer Service Representative',
                'divisi' => 'Pelayanan Nasabah',
                'telepon' => '081455667788',
                'kuota_cuti' => 14,
                'cuti_terpakai' => 3,
                'sisa_cuti' => 11,
                'status_aktif' => true,
            ]
        );

        // 5. Pegawai 3
        $pegawai3 = User::updateOrCreate(
            ['email' => 'pegawai3@bank.co.id'],
            [
                'name' => 'Rian Pratama',
                'nip' => 'PG003',
                'password' => Hash::make('password'),
                'role' => 'pegawai',
                'jabatan' => 'Back Office Settlement',
                'divisi' => 'Operasional Kliring & Kas',
                'telepon' => '081566778899',
                'kuota_cuti' => 14,
                'cuti_terpakai' => 1,
                'sisa_cuti' => 13,
                'status_aktif' => true,
            ]
        );

        // Initial System Settings
        SystemSetting::set('bank_name', 'Bank Mandiri');
        SystemSetting::set('app_title', 'Bank Employee Leave Management System');
        SystemSetting::set('default_annual_leave', 14);
        SystemSetting::set('branch_name', 'Kantor Cabang Utama');

        // Clean sample requests for re-seeding
        LeaveHistory::truncate();
        LeaveRequest::truncate();

        // Sample Leave 1: Approved leave (19-21 November 2026 for Siti Rahmawati) -> shown in image 3!
        $leave1 = LeaveRequest::create([
            'request_code' => 'CUTI-202611-001',
            'user_id' => $pegawai2->id,
            'nip' => $pegawai2->nip,
            'nama_pegawai' => $pegawai2->name,
            'divisi' => $pegawai2->divisi,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-11-19',
            'tanggal_selesai' => '2026-11-21',
            'jumlah_hari' => 3,
            'alasan' => 'Acara keluarga dan keperluan pribadi luar kota',
            'pengganti' => 'Budi Santoso - Teller (ext. 201)',
            'status' => 'Disetujui',
            'disetujui_oleh' => 'Super Admin HRD',
            'catatan_admin' => 'Disetujui. Tugas operasional telah dialihkan dengan baik.',
            'created_at' => Carbon::parse('2026-11-05 09:30:00'),
            'updated_at' => Carbon::parse('2026-11-06 14:15:00'),
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave1->id,
            'request_code' => $leave1->request_code,
            'aksi' => 'Diajukan',
            'status_lama' => null,
            'status_baru' => 'Pending',
            'diubah_oleh' => $pegawai2->name,
            'catatan' => 'Pengajuan cuti diajukan ke sistem.',
            'created_at' => Carbon::parse('2026-11-05 09:30:00'),
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave1->id,
            'request_code' => $leave1->request_code,
            'aksi' => 'Disetujui',
            'status_lama' => 'Pending',
            'status_baru' => 'Disetujui',
            'diubah_oleh' => $superAdmin->name,
            'catatan' => 'Disetujui. Tugas operasional telah dialihkan dengan baik.',
            'created_at' => Carbon::parse('2026-11-06 14:15:00'),
        ]);

        // Sample Leave 2: Pending request for Rian Pratama (25-26 November 2026) -> Sedang Dipesan
        $leave2 = LeaveRequest::create([
            'request_code' => 'CUTI-202611-002',
            'user_id' => $pegawai3->id,
            'nip' => $pegawai3->nip,
            'nama_pegawai' => $pegawai3->name,
            'divisi' => $pegawai3->divisi,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-11-25',
            'tanggal_selesai' => '2026-11-26',
            'jumlah_hari' => 2,
            'alasan' => 'Urusan administrasi perbankan keluarga',
            'pengganti' => 'Andi Wijaya - BO (ext. 204)',
            'status' => 'Pending',
            'disetujui_oleh' => null,
            'catatan_admin' => null,
            'created_at' => Carbon::parse('2026-11-10 11:00:00'),
            'updated_at' => Carbon::parse('2026-11-10 11:00:00'),
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave2->id,
            'request_code' => $leave2->request_code,
            'aksi' => 'Diajukan',
            'status_lama' => null,
            'status_baru' => 'Pending',
            'diubah_oleh' => $pegawai3->name,
            'catatan' => 'Pengajuan cuti menunggu verifikasi Admin.',
            'created_at' => Carbon::parse('2026-11-10 11:00:00'),
        ]);

        // Sample Leave 3: Past approved leave in October 2026 for Ahmad Fauzi (Admin 1)
        $leave3 = LeaveRequest::create([
            'request_code' => 'CUTI-202610-003',
            'user_id' => $admin1->id,
            'nip' => $admin1->nip,
            'nama_pegawai' => $admin1->name,
            'divisi' => $admin1->divisi,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-10-14',
            'tanggal_selesai' => '2026-10-15',
            'jumlah_hari' => 2,
            'alasan' => 'Cuti tahunan berkala',
            'pengganti' => 'Hendro - Spv Kas (ext. 102)',
            'status' => 'Disetujui',
            'disetujui_oleh' => 'Super Admin HRD',
            'catatan_admin' => 'Disetujui.',
            'created_at' => Carbon::parse('2026-10-01 08:30:00'),
            'updated_at' => Carbon::parse('2026-10-02 10:00:00'),
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave3->id,
            'request_code' => $leave3->request_code,
            'aksi' => 'Diajukan',
            'status_lama' => null,
            'status_baru' => 'Pending',
            'diubah_oleh' => $admin1->name,
            'catatan' => 'Pengajuan cuti diajukan.',
            'created_at' => Carbon::parse('2026-10-01 08:30:00'),
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave3->id,
            'request_code' => $leave3->request_code,
            'aksi' => 'Disetujui',
            'status_lama' => 'Pending',
            'status_baru' => 'Disetujui',
            'diubah_oleh' => $superAdmin->name,
            'catatan' => 'Disetujui.',
            'created_at' => Carbon::parse('2026-10-02 10:00:00'),
        ]);

        // Sync with Google Sheets / Local Mirror
        app(GoogleSheetsService::class)->syncAll();
    }
}
