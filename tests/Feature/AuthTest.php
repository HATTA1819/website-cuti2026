<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_without_demo_shortcuts(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Bank Mandiri Area Tasikmalaya')
            ->assertSee('Bank Mandiri Area Tasikmalaya • Internal Use Only')
            ->assertDontSee('Akses Cepat Demo')
            ->assertDontSee('Pemilihan tanggal cuti anti-bentrok');

        $this->get('/quick-login/superadmin')->assertNotFound();
        $this->get('/login/admin')->assertNotFound();
        $this->assertGuest();
    }

    public function test_superadmin_is_redirected_to_superadmin_dashboard(): void
    {
        User::factory()->create(['nip' => 'SA999', 'role' => 'superadmin', 'password' => bcrypt('password123')]);

        $this->post('/login', ['login' => 'SA999', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_admin_is_redirected_to_admin_dashboard_using_nip(): void
    {
        User::factory()->create(['nip' => 'AD999', 'role' => 'admin1', 'password' => bcrypt('password123')]);

        $this->post('/login', ['login' => 'AD999', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_pegawai_is_redirected_to_pegawai_dashboard(): void
    {
        User::factory()->create(['nip' => 'PG998', 'role' => 'pegawai', 'password' => bcrypt('password123')]);

        $this->post('/login', ['login' => 'PG998', 'password' => 'password123'])
            ->assertRedirect(route('portal.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_error_message_for_wrong_password(): void
    {
        User::factory()->create(['nip' => 'PG997', 'password' => bcrypt('password123')]);

        $this->from('/login')->post('/login', ['login' => 'PG997', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'NIP atau password yang Anda masukkan salah.']);

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        User::factory()->create([
            'nip' => 'PG996',
            'password' => bcrypt('password123'),
            'status_aktif' => false,
        ]);

        $this->post('/login', ['login' => 'PG996', 'password' => 'password123'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->create(['nip' => 'PG777', 'password' => bcrypt('password123')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'PG777', 'password' => 'salah']);
        }

        $this->post('/login', ['login' => 'PG777', 'password' => 'password123'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create(['role' => 'admin1']);

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
