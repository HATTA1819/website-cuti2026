<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin1;

    protected User $pegawai1;

    protected User $pegawai2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin HRD',
            'email' => 'superadmin@bank.co.id',
            'role' => 'superadmin',
            'status_aktif' => true,
        ]);

        $this->admin1 = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'admin1@bank.co.id',
            'role' => 'admin1',
            'status_aktif' => true,
        ]);

        $this->pegawai1 = User::factory()->create([
            'name' => 'Budi Santoso',
            'nip' => 'PG001',
            'email' => 'pegawai1@bank.co.id',
            'role' => 'pegawai',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);

        $this->pegawai2 = User::factory()->create([
            'name' => 'Siti Rahmawati',
            'nip' => 'PG002',
            'email' => 'pegawai2@bank.co.id',
            'role' => 'pegawai',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);
    }

    public function test_pegawai_cannot_access_admin_dashboard(): void
    {
        $response = $this->actingAs($this->pegawai1)->get('/admin/dashboard');
        $response->assertRedirect(route('portal.dashboard'));
    }

    public function test_admin_can_approve_leave_request(): void
    {
        $leave = LeaveRequest::create([
            'request_code' => 'CUTI-APP-001',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => Carbon::parse('monday next week')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('tuesday next week')->format('Y-m-d'),
            'jumlah_hari' => 2,
            'alasan' => 'Libur tahunan',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($this->admin1)->post("/admin/verifikasi/{$leave->id}/setujui", [
            'catatan_admin' => 'Disetujui oleh admin 1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Disetujui',
            'disetujui_oleh' => $this->admin1->name,
        ]);

        // Check user quota deducted
        $this->pegawai1->refresh();
        $this->assertEquals(2, $this->pegawai1->cuti_terpakai);
        $this->assertEquals(10, $this->pegawai1->sisa_cuti);
    }

    public function test_approving_leave_automatically_rejects_conflicting_pending_requests(): void
    {
        $startDate = Carbon::parse('monday next week')->format('Y-m-d');
        $endDate = Carbon::parse('wednesday next week')->format('Y-m-d');

        // Request 1 by Pegawai 1: Mon-Wed
        $leave1 = LeaveRequest::create([
            'request_code' => 'CUTI-COMP-001',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'jumlah_hari' => 3,
            'alasan' => 'Pengajuan pegawai 1',
            'status' => 'Pending',
        ]);

        // Request 2 by Pegawai 2: Overlapping Tue-Thu
        $overlapStart = Carbon::parse('tuesday next week')->format('Y-m-d');
        $overlapEnd = Carbon::parse('thursday next week')->format('Y-m-d');

        $leave2 = LeaveRequest::create([
            'request_code' => 'CUTI-COMP-002',
            'user_id' => $this->pegawai2->id,
            'nip' => $this->pegawai2->nip,
            'nama_pegawai' => $this->pegawai2->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $overlapStart,
            'tanggal_selesai' => $overlapEnd,
            'jumlah_hari' => 3,
            'alasan' => 'Pengajuan pegawai 2 (bertentangan)',
            'status' => 'Pending',
        ]);

        // Admin approves Request 1
        $response = $this->actingAs($this->superAdmin)->post("/admin/verifikasi/{$leave1->id}/setujui", [
            'catatan_admin' => 'Disetujui prioritas utama.',
        ]);

        $response->assertSessionHas('success');

        // Assert Request 1 is Approved
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave1->id,
            'status' => 'Disetujui',
        ]);

        // Assert Request 2 was AUTOMATICALLY REJECTED by system!
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave2->id,
            'status' => 'Ditolak',
        ]);

        // Assert LeaveHistory has "Ditolak Otomatis" for Request 2
        $this->assertDatabaseHas('leave_histories', [
            'leave_request_id' => $leave2->id,
            'aksi' => 'Ditolak Otomatis',
            'status_baru' => 'Ditolak',
        ]);
    }

    public function test_admin_can_reject_leave_request_with_reason(): void
    {
        $leave = LeaveRequest::create([
            'request_code' => 'CUTI-REJ-001',
            'user_id' => $this->pegawai1->id,
            'nip' => $this->pegawai1->nip,
            'nama_pegawai' => $this->pegawai1->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => Carbon::parse('monday next week')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('tuesday next week')->format('Y-m-d'),
            'jumlah_hari' => 2,
            'alasan' => 'Libur',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($this->admin1)->post("/admin/verifikasi/{$leave->id}/tolak", [
            'catatan_admin' => 'Jadwal operasional teller sedang padat.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Ditolak',
            'catatan_admin' => 'Jadwal operasional teller sedang padat.',
        ]);
    }
}
