<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_bootstrap_route_requires_correct_token(): void
    {
        config(['app.bootstrap_token' => 'rahasia']);

        $this->get('/system/bootstrap/salah')->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_bootstrap_route_is_disabled_when_token_not_configured(): void
    {
        config(['app.bootstrap_token' => null]);

        $this->get('/system/bootstrap/apapun')->assertNotFound();
    }

    public function test_bootstrap_route_creates_default_accounts_when_users_table_empty(): void
    {
        config(['app.bootstrap_token' => 'rahasia']);

        $this->get('/system/bootstrap/rahasia')->assertOk();

        $this->assertTrue(User::where('nip', 'SA001')->where('role', 'superadmin')->exists());
        $this->assertSame(5, User::count());
    }

    public function test_bootstrap_route_does_not_duplicate_accounts_when_users_already_exist(): void
    {
        config(['app.bootstrap_token' => 'rahasia']);
        User::factory()->create();

        $this->get('/system/bootstrap/rahasia')->assertOk();

        $this->assertSame(1, User::count());
    }
}
