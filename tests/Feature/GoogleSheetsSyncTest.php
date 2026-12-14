<?php

namespace Tests\Feature;

use App\Models\LeaveHistory;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleSheetsSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_sheets_service_saves_all_3_sheets_locally(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Bank',
            'nip' => 'PG001',
            'email' => 'budi@bank.co.id',
            'role' => 'pegawai',
            'divisi' => 'Teller',
            'kuota_cuti' => 12,
            'cuti_terpakai' => 2,
            'sisa_cuti' => 10,
        ]);

        $leave = LeaveRequest::create([
            'request_code' => 'CUTI-TEST-SYNC',
            'user_id' => $user->id,
            'nip' => $user->nip,
            'nama_pegawai' => $user->name,
            'divisi' => $user->divisi,
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => Carbon::parse('next monday')->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse('next tuesday')->format('Y-m-d'),
            'jumlah_hari' => 2,
            'alasan' => 'Uji coba sinkronisasi sheet',
            'status' => 'Pending',
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave->id,
            'request_code' => $leave->request_code,
            'aksi' => 'Diajukan',
            'status_lama' => null,
            'status_baru' => 'Pending',
            'diubah_oleh' => $user->name,
            'catatan' => 'Diajukan ke sistem',
            'created_at' => Carbon::now(),
        ]);

        $service = app(GoogleSheetsService::class);
        $syncResult = $service->syncAll();

        $this->assertTrue($syncResult['users']);
        $this->assertTrue($syncResult['leave_requests']);
        $this->assertTrue($syncResult['leave_history']);

        // Check local mirror data
        $usersMirror = $service->getLocalMirror('Users');
        $this->assertNotEmpty($usersMirror);
        $this->assertEquals('ID', $usersMirror[0][0]);
        $this->assertEquals('NIP', $usersMirror[0][1]);
        $this->assertEquals('Nama', $usersMirror[0][2]);

        $requestsMirror = $service->getLocalMirror('Leave Requests');
        $this->assertNotEmpty($requestsMirror);
        $this->assertEquals('Kode Pengajuan', $requestsMirror[0][1]);
        $this->assertEquals('CUTI-TEST-SYNC', $requestsMirror[1][1]);

        $historyMirror = $service->getLocalMirror('Leave History');
        $this->assertNotEmpty($historyMirror);
        $this->assertEquals('Aksi', $historyMirror[0][3]);
        $this->assertEquals('Diajukan', $historyMirror[1][3]);

        // Check CSV export
        $csv = $service->exportCsv('Leave Requests');
        $this->assertStringContainsString('CUTI-TEST-SYNC', $csv);
        $this->assertStringContainsString('Budi Bank', $csv);
    }
}
