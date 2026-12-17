<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleSheetsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SuperAdminUserImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(GoogleSheetsService::class)->shouldReceive('syncUsersSheet')->andReturn(true);

        $this->superAdmin = User::factory()->create(['role' => 'superadmin', 'nip' => 'SA001']);
    }

    public function test_super_admin_can_import_users_from_csv(): void
    {
        $csv = "NIP,Role,Nama,Password,Divisi,Jabatan,Kuota Cuti\n"
            ."PG500,pegawai,Pegawai Impor Satu,password123,Pelayanan Nasabah,Teller,14\n"
            ."PG501,admin1,Pegawai Impor Dua,password123,Operasional Cabang,Supervisor,12\n";

        $file = UploadedFile::fake()->createWithContent('pegawai.csv', $csv);

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.users.import'), ['file' => $file])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['nip' => 'PG500', 'name' => 'Pegawai Impor Satu', 'role' => 'pegawai', 'jabatan' => 'Teller', 'kuota_cuti' => 14, 'sisa_cuti' => 14]);
        $this->assertDatabaseHas('users', ['nip' => 'PG501', 'name' => 'Pegawai Impor Dua', 'role' => 'admin1', 'jabatan' => 'Supervisor', 'kuota_cuti' => 12]);
    }

    public function test_import_accepts_role_regardless_of_case(): void
    {
        $csv = "NIP,Role,Nama,Password,Divisi,Jabatan,Kuota Cuti\n"
            ."PG700,Pegawai,Pegawai Huruf Besar,password123,Operasional,Teller,14\n"
            ."PG701,ADMIN1,Admin Huruf Besar,password123,Operasional,Supervisor,12\n";

        $file = UploadedFile::fake()->createWithContent('pegawai.csv', $csv);

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.users.import'), ['file' => $file])
            ->assertSessionHas('success', 'Impor selesai: 2 akun berhasil dibuat.');

        $this->assertDatabaseHas('users', ['nip' => 'PG700', 'role' => 'pegawai']);
        $this->assertDatabaseHas('users', ['nip' => 'PG701', 'role' => 'admin1']);
    }

    public function test_import_skips_duplicate_nip_and_invalid_rows_but_keeps_valid_ones(): void
    {
        User::factory()->create(['nip' => 'PG600']);

        $csv = "NIP,Role,Nama,Password,Divisi,Jabatan,Kuota Cuti\n"
            ."PG600,pegawai,Sudah Terdaftar,password123,Operasional,Teller,14\n" // duplicate nip
            .",pegawai,Tanpa NIP,password123,Operasional,Teller,14\n" // missing nip
            ."PG601,bukan_role,Role Salah,password123,Operasional,Teller,14\n" // invalid role
            ."PG602,pegawai,Password Pendek,123,Operasional,Teller,14\n" // password too short
            ."PG603,pegawai,Pegawai Valid,password123,Operasional,Teller,14\n"; // valid

        $file = UploadedFile::fake()->createWithContent('pegawai.csv', $csv);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('superadmin.users.import'), ['file' => $file]);

        $response->assertSessionHas('success', 'Impor selesai: 1 akun berhasil dibuat.');
        $this->assertCount(4, $response->getSession()->get('import_errors'));

        $this->assertDatabaseHas('users', ['nip' => 'PG603', 'jabatan' => 'Teller']);
        $this->assertDatabaseMissing('users', ['nip' => 'PG601']);
        $this->assertDatabaseMissing('users', ['nip' => 'PG602']);
        $this->assertSame(1, User::where('nip', 'PG600')->count());
    }

    public function test_download_import_template_returns_csv_with_expected_headers(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('superadmin.users.import_template'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('NIP,Role,Nama,Password,Divisi,Jabatan', $content);
        $this->assertStringContainsString('Kuota Cuti', $content);
    }
}
