<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleSheetsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(GoogleSheetsService::class)->shouldReceive('syncUsersSheet')->andReturn(true);
    }

    public function test_super_admin_can_update_user_without_phone_number(): void
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin', 'nip' => 'SA001']);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'nip' => 'PG001', 'kuota_cuti' => 14, 'cuti_terpakai' => 2, 'sisa_cuti' => 12]);

        $this->actingAs($superAdmin)->put("/superadmin/users/{$pegawai->id}", [
            'nip' => 'PG001',
            'name' => 'Budi Baru',
            'email' => 'budi.baru@bank.co.id',
            'role' => 'pegawai',
            'jabatan' => 'Teller',
            'divisi' => 'Operasional',
            'kuota_cuti' => 14,
            'status_aktif' => 1,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $pegawai->refresh();
        $this->assertSame('Budi Baru', $pegawai->name);
        $this->assertSame('budi.baru@bank.co.id', $pegawai->email);
        $this->assertSame(12, $pegawai->sisa_cuti);
    }

    public function test_super_admin_can_create_user_without_phone_number(): void
    {
        $superAdmin = User::factory()->create(['role' => 'superadmin', 'nip' => 'SA001']);

        $this->actingAs($superAdmin)->post('/superadmin/users', [
            'nip' => 'PG009',
            'name' => 'Siti Baru',
            'email' => 'siti@bank.co.id',
            'password' => 'rahasia123',
            'role' => 'pegawai',
            'kuota_cuti' => 14,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['nip' => 'PG009', 'email' => 'siti@bank.co.id', 'sisa_cuti' => 14]);
    }
}
