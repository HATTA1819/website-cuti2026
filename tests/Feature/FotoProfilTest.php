<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoProfilTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->pegawai = User::factory()->create([
            'name' => 'Budi Santoso',
            'nip' => 'PG001',
            'role' => 'pegawai',
            'status_aktif' => true,
        ]);
    }

    public function test_pegawai_can_upload_profile_photo(): void
    {
        $this->actingAs($this->pegawai)
            ->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->image('saya.jpg', 400, 400)])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $path = $this->pegawai->fresh()->foto_profil;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->pegawai->fresh())->get('/portal/profil')
            ->assertOk()
            ->assertSee('storage/'.$path, false);
    }

    public function test_replacing_photo_deletes_old_file(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->image('a.jpg')]);
        $old = $this->pegawai->fresh()->foto_profil;

        $this->actingAs($this->pegawai)->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->image('b.png')]);
        $new = $this->pegawai->fresh()->foto_profil;

        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }

    public function test_photo_must_be_an_image_under_2mb(): void
    {
        $this->actingAs($this->pegawai)
            ->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('foto');

        $this->actingAs($this->pegawai)
            ->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->image('besar.jpg')->size(3000)])
            ->assertSessionHasErrors('foto');

        $this->assertNull($this->pegawai->fresh()->foto_profil);
    }

    public function test_pegawai_can_delete_profile_photo(): void
    {
        $this->actingAs($this->pegawai)->post('/portal/profil/foto', ['foto' => UploadedFile::fake()->image('a.jpg')]);
        $path = $this->pegawai->fresh()->foto_profil;

        $this->actingAs($this->pegawai)->delete('/portal/profil/foto')->assertSessionHas('success');

        $this->assertNull($this->pegawai->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_riwayat_page_no_longer_has_ajukan_button_in_header(): void
    {
        $this->actingAs($this->pegawai)->get('/portal/cuti/riwayat')
            ->assertOk()
            ->assertDontSee('<i class="bi bi-plus"></i> Ajukan', false);
    }
}
