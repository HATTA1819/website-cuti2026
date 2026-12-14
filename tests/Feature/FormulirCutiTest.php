<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormulirCutiTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-21 08:00:00');
        HariLibur::flush();

        $this->pegawai = User::factory()->create([
            'name' => 'Hana Sukmawati',
            'nip' => '2399805951',
            'divisi' => 'CSR KCP Ciamis Cikoneng',
            'role' => 'pegawai',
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

    private function payload(array $formulir = []): array
    {
        return [
            'jenis_pengajuan' => 'Cuti',
            'kategori' => 'Cuti Tahunan',
            'jenis_absen' => 'Block Leave',
            'tanggal_mulai' => '2026-11-09',
            'tanggal_selesai' => '2026-11-13',
            'alasan' => 'Block leave tahunan',
            'formulir' => array_merge([
                'mulai_dinas' => '2023-12-01',
                'alamat_cuti' => 'Dusun Kereteg RT 008 RW 003 Desa Mekarjadi - 082219791250',
                'pengganti_1' => 'Rina',
                'kota' => 'Tasikmalaya',
                'kepala_unit_nama' => 'Annisa Ardianti',
                'kepala_unit_jabatan' => 'Branch Manager',
                'penyetuju_nama' => 'Kurniawan Kusuma M',
                'penyetuju_jabatan' => 'Area Service Manager',
            ], $formulir),
        ];
    }

    public function test_cuti_submission_stores_formulir_data_and_offers_download(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', $this->payload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('formulir_id');

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame('Tasikmalaya', $leave->formulir('kota'));
        $this->assertSame('Rina', $leave->pengganti);

        $this->actingAs($this->pegawai)->get('/portal/cuti/riwayat')
            ->assertOk()
            ->assertSee(route('portal.cuti.formulir', $leave->id));
    }

    public function test_cuti_requires_manual_formulir_fields(): void
    {
        $this->actingAs($this->pegawai)->from('/portal/cuti/ajukan')->post('/portal/cuti/ajukan', $this->payload([
            'mulai_dinas' => '',
            'alamat_cuti' => '',
            'pengganti_1' => '',
            'kota' => '',
        ]))->assertSessionHasErrors([
            'formulir.mulai_dinas', 'formulir.alamat_cuti', 'formulir.pengganti_1', 'formulir.kota',
        ]);
    }

    public function test_izin_does_not_require_formulir_fields(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', [
            'jenis_pengajuan' => 'Izin',
            'kategori' => 'Kesehatan',
            'jenis_absen' => 'Ijin General Check Up',
            'tanggal_mulai' => '2026-10-22',
            'tanggal_selesai' => '2026-10-22',
            'alasan' => 'Check up tahunan',
        ])->assertSessionHasNoErrors();
    }

    public function test_pegawai_can_download_own_formulir_pdf(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', $this->payload());
        $leave = LeaveRequest::firstOrFail();

        $response = $this->actingAs($this->pegawai)->get("/portal/cuti/{$leave->id}/formulir");

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename="Formulir-Cuti-'.$leave->request_code.'.pdf"', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_formulir_template_contains_auto_and_manual_data(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', $this->payload());
        $leave = LeaveRequest::firstOrFail();

        $html = view('portal.formulir-cuti-pdf', ['leave' => $leave, 'user' => $this->pegawai])->render();

        foreach ([
            'FORMULIR PERMOHONAN CUTI TAHUNAN',
            'Hana Sukmawati', '2399805951', 'CSR KCP Ciamis Cikoneng', '01 Desember 2023',
            '5 hk / mulai 09 November 2026 s.d. 13 November 2026',
            'Dusun Kereteg RT 008 RW 003', 'Block Leave',
            'Annisa Ardianti', 'Kurniawan Kusuma M', 'Tasikmalaya, 21 Oktober 2026',
        ] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_pegawai_cannot_download_other_employee_formulir(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/cuti/ajukan', $this->payload());
        $leave = LeaveRequest::firstOrFail();

        $other = User::factory()->create(['role' => 'pegawai', 'nip' => 'PG999', 'status_aktif' => true]);

        $this->actingAs($other)->get("/portal/cuti/{$leave->id}/formulir")->assertNotFound();
    }
}
