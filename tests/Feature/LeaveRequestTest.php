<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai1;

    protected User $pegawai2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai1 = User::factory()->create([
            'name' => 'Pegawai Satu',
            'nip' => 'PG001',
            'email' => 'pegawai1@bank.co.id',
            'role' => 'pegawai',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);

        $this->pegawai2 = User::factory()->create([
            'name' => 'Pegawai Dua',
            'nip' => 'PG002',
            'email' => 'pegawai2@bank.co.id',
            'role' => 'pegawai',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);
    }

    public function test_pegawai_can_submit_valid_leave_request(): void
    {
        $response = $this->actingAs($this->pegawai1)->post('/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Persalinan',
            'jenis_absen' => 'Melahirkan',
            'formulir' => ['mulai_dinas' => '2023-12-01', 'alamat_cuti' => 'Jl. Merdeka 1 - 0812', 'pengganti_1' => 'Rina', 'kota' => 'Tasikmalaya'],
            'tanggal_mulai' => Carbon::parse('monday next week')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('tuesday next week')->format('Y-m-d'),
            'alasan' => 'Keperluan keluarga penting',
            'pengganti' => 'Rina (ext. 202)',
        ]);

        $response->assertRedirect(route('portal.cuti.riwayat'));
        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $this->pegawai1->id,
            'status' => 'Pending',
            'jumlah_hari' => 2,
        ]);
        $this->assertDatabaseHas('leave_histories', [
            'aksi' => 'Diajukan',
            'status_baru' => 'Pending',
        ]);
    }

    public function test_anti_bentrok_rejects_dates_overlapping_with_pending_leave(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');
        $nextWednesday = Carbon::parse('wednesday next week')->format('Y-m-d');

        // Pegawai 1 submits Monday to Wednesday
        LeaveRequest::create([
            'request_code' => 'CUTI-TEST-001',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextWednesday,
            'jumlah_hari' => 3,
            'alasan' => 'Cuti pegawai satu',
            'status' => 'Pending',
        ]);

        // Pegawai 2 tries to submit overlapping Tuesday to Thursday
        $nextTuesday = Carbon::parse('tuesday next week')->format('Y-m-d');
        $nextThursday = Carbon::parse('thursday next week')->format('Y-m-d');

        $response = $this->actingAs($this->pegawai2)->from('/cuti/ajukan')->post('/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Persalinan',
            'jenis_absen' => 'Melahirkan',
            'formulir' => ['mulai_dinas' => '2023-12-01', 'alamat_cuti' => 'Jl. Merdeka 1 - 0812', 'pengganti_1' => 'Rina', 'kota' => 'Tasikmalaya'],
            'tanggal_mulai' => $nextTuesday,
            'tanggal_selesai' => $nextThursday,
            'alasan' => 'Mencoba ambil tanggal bentrok',
            'pengganti' => 'Andi',
        ]);

        $response->assertRedirect('/cuti/ajukan');
        $response->assertSessionHasErrors('tanggal_mulai');

        // Verify Pegawai 2 request was NOT saved
        $this->assertDatabaseMissing('leave_requests', [
            'user_id' => $this->pegawai2->id,
        ]);
    }

    public function test_anti_bentrok_rejects_dates_overlapping_with_approved_leave(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');
        $nextWednesday = Carbon::parse('wednesday next week')->format('Y-m-d');

        // Pegawai 1 already has Approved leave
        LeaveRequest::create([
            'request_code' => 'CUTI-TEST-002',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextWednesday,
            'jumlah_hari' => 3,
            'alasan' => 'Cuti pegawai satu',
            'status' => 'Disetujui',
        ]);

        // Pegawai 2 tries to submit overlapping date
        $response = $this->actingAs($this->pegawai2)->from('/cuti/ajukan')->post('/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Persalinan',
            'jenis_absen' => 'Melahirkan',
            'formulir' => ['mulai_dinas' => '2023-12-01', 'alamat_cuti' => 'Jl. Merdeka 1 - 0812', 'pengganti_1' => 'Rina', 'kota' => 'Tasikmalaya'],
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextMonday,
            'alasan' => 'Ambil hari senin',
        ]);

        $response->assertSessionHasErrors('tanggal_mulai');
        $this->assertDatabaseMissing('leave_requests', [
            'user_id' => $this->pegawai2->id,
        ]);
    }

    public function test_pegawai_can_cancel_own_pending_leave(): void
    {
        $leave = LeaveRequest::create([
            'request_code' => 'CUTI-TEST-003',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => Carbon::parse('monday next week')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('tuesday next week')->format('Y-m-d'),
            'jumlah_hari' => 2,
            'alasan' => 'Akan dibatalkan',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($this->pegawai1)->post("/cuti/{$leave->id}/batal");

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Dibatalkan',
        ]);
    }
}
