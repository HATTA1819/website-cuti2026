<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockLeaveTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        // Senin, 14 Desember 2026. Jumat 25 Desember 2026 = tanggal merah (Natal) di daftar default.
        Carbon::setTestNow('2026-12-14 08:00:00');
        HariLibur::flush();

        $this->pegawai = User::factory()->create([
            'role' => 'pegawai',
            'nip' => 'PG010',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 0,
            'sisa_cuti' => 12,
            'status_aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        HariLibur::flush();

        parent::tearDown();
    }

    private function ajukan(string $jenisAbsen, string $mulai, string $selesai)
    {
        return $this->actingAs($this->pegawai)->from('/portal/cuti/ajukan')->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Tahunan',
            'jenis_absen' => $jenisAbsen,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'alasan' => 'Liburan keluarga akhir tahun',
            'formulir' => [
                'mulai_dinas' => '2023-12-01',
                'alamat_cuti' => 'Dusun Kereteg RT 008 RW 003 - 082219791250',
                'pengganti_1' => 'Rina',
                'kota' => 'Tasikmalaya',
            ],
        ]);
    }

    private function blockLeave(string $status, string $mulai = '2026-12-15', string $selesai = '2026-12-21'): LeaveRequest
    {
        return LeaveRequest::create([
            'request_code' => 'CUTI-BL-'.$status,
            'user_id' => $this->pegawai->id,
            'nip' => $this->pegawai->nip,
            'nama_pegawai' => $this->pegawai->name,
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Tahunan',
            'jenis_absen' => 'Block Leave',
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'jumlah_hari' => 5,
            'alasan' => 'Block leave',
            'status' => $status,
        ]);
    }

    public function test_block_leave_of_exactly_five_work_days_is_accepted(): void
    {
        // Selasa 15 – Senin 21 Des: 15,16,17,18,21 = 5 hari kerja
        $this->ajukan('Block Leave', '2026-12-15', '2026-12-21')
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('portal.cuti.riwayat'));

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $this->pegawai->id,
            'jenis_absen' => 'Block Leave',
            'jenis_cuti' => 'Cuti Tahunan',
            'jumlah_hari' => 5,
        ]);
    }

    public function test_block_leave_cannot_span_a_tanggal_merah_in_the_middle(): void
    {
        // 21-28 Des mencakup 25 Des (Natal) di tengah rentang - rentang seperti ini kini ditolak total,
        // bukan hanya tidak dihitung ke jumlah hari kerja.
        $this->ajukan('Block Leave', '2026-12-21', '2026-12-28')->assertSessionHasErrors('tanggal_selesai');

        $this->assertDatabaseMissing('leave_requests', ['user_id' => $this->pegawai->id]);
    }

    public function test_block_leave_with_fewer_than_five_work_days_is_rejected(): void
    {
        $this->ajukan('Block Leave', '2026-12-15', '2026-12-18')->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseMissing('leave_requests', ['user_id' => $this->pegawai->id]);
    }

    public function test_block_leave_cannot_end_on_tanggal_merah(): void
    {
        // 25 Des (Hari Raya Natal) sendiri tidak boleh dipilih sebagai tanggal selesai.
        $this->ajukan('Block Leave', '2026-12-21', '2026-12-25')->assertSessionHasErrors('tanggal_selesai');
    }

    public function test_cannot_start_on_tanggal_merah(): void
    {
        // 25 Des (Hari Raya Natal) sendiri tidak boleh dipilih sebagai tanggal mulai.
        $this->ajukan('Block Leave', '2026-12-25', '2026-12-31')->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseMissing('leave_requests', ['user_id' => $this->pegawai->id]);
    }

    public function test_block_leave_only_once_per_year(): void
    {
        $this->blockLeave('Pending');

        // Rabu 16 - Selasa 22 Des: 16,17,18,21,22 = 5 hari kerja bersih tanpa tanggal merah, di tahun yang sama.
        $this->ajukan('Block Leave', '2026-12-16', '2026-12-22')->assertSessionHasErrors('jenis_absen');
    }

    public function test_potong_cuti_requires_block_leave(): void
    {
        $this->ajukan('Ijin Potong Cuti', '2026-12-22', '2026-12-22')->assertSessionHasErrors('jenis_absen');

        $this->assertDatabaseMissing('leave_requests', ['user_id' => $this->pegawai->id]);
    }

    public function test_potong_cuti_requires_block_leave_to_be_approved(): void
    {
        $this->blockLeave('Pending');

        $this->ajukan('Ijin Potong Cuti', '2026-12-22', '2026-12-22')->assertSessionHasErrors('jenis_absen');
    }

    public function test_potong_cuti_allowed_only_after_approved_block_leave_ends(): void
    {
        $this->blockLeave('Disetujui');

        $this->ajukan('Ijin Potong Cuti', '2026-12-18', '2026-12-18')->assertSessionHasErrors('tanggal_mulai');

        $this->ajukan('Ijin Potong Cuti', '2026-12-22', '2026-12-22')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $this->pegawai->id,
            'jenis_absen' => 'Ijin Potong Cuti',
            'kode_absen' => 1,
        ]);
    }

    public function test_form_locks_potong_cuti_until_block_leave_is_approved(): void
    {
        $this->actingAs($this->pegawai)->get('/portal/cuti/ajukan')
            ->assertOk()
            ->assertSee('Block Leave')
            ->assertSee('Ajukan Block Leave terlebih dahulu');
    }

    public function test_superadmin_can_update_tanggal_merah(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status_aktif' => true]);

        $this->actingAs($admin)->post('/superadmin/konfigurasi/hari-libur', [
            'hari_libur' => "2026-12-16 Libur Khusus\n2026-12-25 Hari Raya Natal",
        ])->assertSessionHasNoErrors();

        // 15,(16 libur),17,18,21 → hanya 4 hari kerja
        $this->assertSame(4, LeaveRequest::countWorkDays('2026-12-15', '2026-12-21'));

        $this->actingAs($admin)->post('/superadmin/konfigurasi/hari-libur', [
            'hari_libur' => 'besok libur',
        ])->assertSessionHasErrors('hari_libur');
    }
}
