<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin1;

    protected User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'email' => 'superadmin@bank.co.id',
            'nip' => 'SA001',
            'role' => 'superadmin',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);

        $this->admin1 = User::factory()->create([
            'email' => 'admin1@bank.co.id',
            'nip' => 'AD001',
            'role' => 'admin1',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);

        $this->pegawai = User::factory()->create([
            'email' => 'pegawai@bank.co.id',
            'nip' => 'PG001',
            'role' => 'pegawai',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);
    }

    public function test_all_employee_portal_and_internal_pages_render_successfully(): void
    {
        // 1. Login Page
        $this->get('/login')->assertStatus(200);

        // 2. Employee Portal: Dashboard Pegawai
        $this->actingAs($this->pegawai)->get('/portal/dashboard')
            ->assertStatus(200)
            ->assertSee('Sisa cuti tahunan');

        // 3. Employee Portal: Kalender Cuti
        $this->actingAs($this->pegawai)->get('/portal/kalender')
            ->assertStatus(200)
            ->assertSee('Kalender Jadwal Cuti');

        // 4. Employee Portal: Form Pengajuan Cuti
        $this->actingAs($this->pegawai)->get('/portal/cuti/ajukan')
            ->assertStatus(200)
            ->assertSee('Ajukan Izin / Cuti');

        // 5. Employee Portal: Riwayat Cuti
        $this->actingAs($this->pegawai)->get('/portal/cuti/riwayat')
            ->assertStatus(200)
            ->assertSee('Riwayat Pengajuan Cuti');

        // 6. Employee Portal: Profil Pegawai
        $this->actingAs($this->pegawai)->get('/portal/profil')
            ->assertStatus(200)
            ->assertSee('Informasi Akun Pegawai');

        // 7. Internal Bank: Dashboard Admin
        $this->actingAs($this->admin1)->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Admin Verifikator');

        // 8. Internal Bank: Manajemen Pengajuan Cuti (Verifikasi & Approval)
        $this->actingAs($this->admin1)->get('/admin/verifikasi')
            ->assertStatus(200)
            ->assertSee('Verifikasi');

        // 9. Internal Bank: Manajemen Data Pegawai
        $this->actingAs($this->admin1)->get('/admin/pegawai')
            ->assertStatus(200)
            ->assertSee('Data Pegawai Bank');

        // 10. Internal Bank: Kalender Seluruh Pegawai Admin
        $this->actingAs($this->admin1)->get('/kalender')
            ->assertStatus(200)
            ->assertSee('Kalender Cuti Pegawai');

        // 11. Internal Bank: Manajemen Akun dan Role (Super Admin)
        $this->actingAs($this->superAdmin)->get('/superadmin/users')
            ->assertStatus(200)
            ->assertSee('Manajemen Akun');

        // 12. Internal Bank: Laporan Cuti
        $this->actingAs($this->superAdmin)->get('/superadmin/laporan')
            ->assertStatus(200)
            ->assertSee('Laporan Rekapitulasi Cuti');

        // 13. Internal Bank: Konfigurasi Sistem
        $this->actingAs($this->superAdmin)->get('/superadmin/konfigurasi')
            ->assertStatus(200)
            ->assertSee('Konfigurasi Kuota');
    }
}
