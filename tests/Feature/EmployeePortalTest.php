<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeePortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected User $otherPegawai;

    protected User $admin1;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai = User::factory()->create([
            'name' => 'Budi Santoso',
            'nip' => 'PG001',
            'email' => 'budi@bank.co.id',
            'role' => 'pegawai',
            'divisi' => 'Teller Layanan Nasabah',
            'jabatan' => 'Teller',
            'telepon' => '081234567890',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);

        $this->otherPegawai = User::factory()->create([
            'name' => 'Siti Rahmawati',
            'nip' => 'PG002',
            'email' => 'siti@bank.co.id',
            'role' => 'pegawai',
            'divisi' => 'Customer Service',
            'jabatan' => 'CS Representative',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 2,
            'sisa_cuti' => 10,
            'status_aktif' => true,
        ]);

        $this->admin1 = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'nip' => 'AD001',
            'email' => 'admin1@bank.co.id',
            'role' => 'admin1',
            'status_aktif' => true,
        ]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin HRD',
            'nip' => 'SA001',
            'email' => 'superadmin@bank.co.id',
            'role' => 'superadmin',
            'status_aktif' => true,
        ]);
    }

    public function test_pegawai_can_access_all_employee_portal_pages(): void
    {
        // 1. Beranda
        $this->actingAs($this->pegawai)->get('/portal/dashboard')
            ->assertStatus(200)
            ->assertSee('Halo, Budi')
            ->assertSee('Sisa cuti tahunan')
            ->assertSee('Status Pengajuan');

        // 2. Kalender
        $this->actingAs($this->pegawai)->get('/portal/kalender')
            ->assertStatus(200)
            ->assertSee('Kalender Jadwal Cuti')
            ->assertSee('Tersedia (Hijau)')
            ->assertSee('Pending (Kuning)')
            ->assertSee('Disetujui (Merah)');

        // 3. Form Ajukan Cuti
        $this->actingAs($this->pegawai)->get('/portal/cuti/ajukan')
            ->assertStatus(200)
            ->assertSee('Ajukan Izin / Cuti')
            ->assertSee('Ijin Potong Cuti')
            ->assertSee('Sakit Dengan Surat Dokter');

        // 4. Riwayat Cuti
        $this->actingAs($this->pegawai)->get('/portal/cuti/riwayat')
            ->assertStatus(200)
            ->assertSee('Riwayat Pengajuan Cuti');

        // 5. Profil
        $this->actingAs($this->pegawai)->get('/portal/profil')
            ->assertStatus(200)
            ->assertSee('Informasi Akun Pegawai')
            ->assertSee($this->pegawai->nip)
            ->assertSee($this->pegawai->email);
    }

    public function test_pegawai_is_strictly_forbidden_from_admin_and_superadmin_pages(): void
    {
        // Pegawai cannot access Admin Dashboard
        $response1 = $this->actingAs($this->pegawai)->get('/admin/dashboard');
        $response1->assertRedirect(route('portal.dashboard'));
        $response1->assertSessionHas('error');

        // Pegawai cannot access Verifikasi
        $response2 = $this->actingAs($this->pegawai)->get('/admin/verifikasi');
        $response2->assertRedirect(route('portal.dashboard'));
        $response2->assertSessionHas('error');

        // Pegawai cannot access Super Admin User Management
        $response3 = $this->actingAs($this->pegawai)->get('/superadmin/users');
        $response3->assertRedirect(route('portal.dashboard'));
        $response3->assertSessionHas('error');
    }

    public function test_admin1_cannot_access_superadmin_pages(): void
    {
        $response = $this->actingAs($this->admin1)->get('/superadmin/users');
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('error');
    }

    public function test_pegawai_can_submit_leave_through_portal(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');
        $nextTuesday = Carbon::parse('tuesday next week')->format('Y-m-d');

        $response = $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Persalinan',
            'jenis_absen' => 'Melahirkan',
            'formulir' => ['mulai_dinas' => '2023-12-01', 'alamat_cuti' => 'Jl. Merdeka 1 - 0812', 'pengganti_1' => 'Rina', 'kota' => 'Tasikmalaya'],
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextTuesday,
            'alasan' => 'Urusan keluarga penting',
            'keterangan_tambahan' => 'Handover ke Rina (ext. 201)',
        ]);

        $response->assertRedirect(route('portal.cuti.riwayat'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $this->pegawai->id,
            'nama_pegawai' => 'Budi Santoso',
            'status' => 'Pending',
            'jumlah_hari' => 2,
        ]);
    }

    public function test_pegawai_can_submit_izin_with_jenis_absen(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');

        $response = $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Izin',
            'kategori' => 'Kesehatan',
            'jenis_absen' => 'Sakit Dengan Surat Dokter',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextMonday,
            'alasan' => 'Demam tinggi, ada surat dokter',
        ]);

        $response->assertRedirect(route('portal.cuti.riwayat'));

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $this->pegawai->id,
            'jenis_pengajuan' => 'Izin',
            'kategori' => 'Kesehatan',
            'kode_absen' => 18,
            'jenis_absen' => 'Sakit Dengan Surat Dokter',
            'jenis_cuti' => 'Izin Kesehatan',
        ]);
        $this->assertStringStartsWith('IZIN-', LeaveRequest::where('user_id', $this->pegawai->id)->value('request_code'));
    }

    public function test_izin_is_not_blocked_by_other_employee_leave(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');

        LeaveRequest::create([
            'request_code' => 'CUTI-EXIST-02',
            'user_id' => $this->otherPegawai->id,
            'nip' => $this->otherPegawai->nip,
            'nama_pegawai' => $this->otherPegawai->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextMonday,
            'jumlah_hari' => 1,
            'alasan' => 'Cuti Siti',
            'status' => 'Disetujui',
        ]);

        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Izin',
            'kategori' => 'Kematian',
            'jenis_absen' => 'Peristiwa Duka Dalam Kota',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextMonday,
            'alasan' => 'Keluarga meninggal dunia',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', ['user_id' => $this->pegawai->id, 'kode_absen' => 7]);
    }

    public function test_jenis_absen_must_match_selected_kategori(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');

        $this->actingAs($this->pegawai)->from('/portal/cuti/ajukan')->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Izin',
            'kategori' => 'Cuti Tahunan',
            'jenis_absen' => 'Haid',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextMonday,
            'alasan' => 'Kombinasi tidak valid',
        ])->assertSessionHasErrors(['kategori', 'jenis_absen']);

        $this->assertDatabaseMissing('leave_requests', ['user_id' => $this->pegawai->id]);
    }

    public function test_portal_anti_bentrok_blocks_conflicting_dates(): void
    {
        $nextMonday = Carbon::parse('monday next week')->format('Y-m-d');
        $nextWednesday = Carbon::parse('wednesday next week')->format('Y-m-d');

        // Other employee already booked Mon - Wed
        LeaveRequest::create([
            'request_code' => 'CUTI-EXIST-01',
            'user_id' => $this->otherPegawai->id,
            'nip' => $this->otherPegawai->nip,
            'nama_pegawai' => $this->otherPegawai->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $nextMonday,
            'tanggal_selesai' => $nextWednesday,
            'jumlah_hari' => 3,
            'alasan' => 'Cuti Siti',
            'status' => 'Pending',
        ]);

        // Budi attempts to take Tuesday
        $nextTuesday = Carbon::parse('tuesday next week')->format('Y-m-d');

        $response = $this->actingAs($this->pegawai)->from('/portal/cuti/ajukan')->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Persalinan',
            'jenis_absen' => 'Melahirkan',
            'formulir' => ['mulai_dinas' => '2023-12-01', 'alamat_cuti' => 'Jl. Merdeka 1 - 0812', 'pengganti_1' => 'Rina', 'kota' => 'Tasikmalaya'],
            'tanggal_mulai' => $nextTuesday,
            'tanggal_selesai' => $nextTuesday,
            'alasan' => 'Mencoba ambil hari selasa',
        ]);

        $response->assertRedirect('/portal/cuti/ajukan');
        $response->assertSessionHasErrors('tanggal_mulai');
        $this->assertDatabaseMissing('leave_requests', [
            'user_id' => $this->pegawai->id,
        ]);
    }

    public function test_pegawai_can_cancel_own_pending_leave_on_portal(): void
    {
        $leave = LeaveRequest::create([
            'request_code' => 'CUTI-CAN-01',
            'user_id' => $this->pegawai->id,
            'nip' => $this->pegawai->nip,
            'nama_pegawai' => $this->pegawai->name,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => Carbon::parse('monday next week')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('tuesday next week')->format('Y-m-d'),
            'jumlah_hari' => 2,
            'alasan' => 'Akan dibatalkan',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($this->pegawai)->post("/portal/cuti/{$leave->id}/batal");

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Dibatalkan',
        ]);
    }

    public function test_pegawai_can_update_allowed_profile_info(): void
    {
        $response = $this->actingAs($this->pegawai)->put('/portal/profil', [
            'name' => 'Budi Santoso S.E.',
            'role' => 'superadmin', // Attempted forgery
            'kuota_cuti' => 30,      // Attempted forgery
            'email' => 'palsu@example.com', // Attempted forgery
        ]);

        $response->assertSessionHas('success');

        $originalEmail = $this->pegawai->email;
        $this->pegawai->refresh();
        $this->assertEquals('Budi Santoso S.E.', $this->pegawai->name);
        $this->assertEquals($originalEmail, $this->pegawai->email);
        // Ensure role and quota were NOT modified
        $this->assertEquals('pegawai', $this->pegawai->role);
        $this->assertEquals(12, $this->pegawai->kuota_cuti);
    }
}
