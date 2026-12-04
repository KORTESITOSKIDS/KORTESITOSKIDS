<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();

        Route::middleware(['api', 'auth:sanctum', 'role:admin'])->get('/api/test/admin', fn () => 'ok');
        Route::middleware(['api', 'auth:sanctum', 'role:admin,worker'])->get('/api/test/staff', fn () => 'ok');
    }

    public function test_admin_route_only_lets_the_admin_in(): void
    {
        $this->actingAs(User::factory()->admin()->create())->getJson('/api/test/admin')->assertOk();
    }

    public function test_worker_and_client_are_blocked_from_admin_routes(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/test/admin')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 403)
            ->assertJsonPath('message', 'No tienes permiso para esto.');

        $this->actingAs(User::factory()->create())->getJson('/api/test/admin')->assertForbidden();
    }

    public function test_a_route_can_allow_several_roles(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/test/staff')->assertOk();
        $this->actingAs(User::factory()->create())->getJson('/api/test/staff')->assertForbidden();
    }

    public function test_deactivated_admin_is_blocked(): void
    {
        $this->actingAs(User::factory()->admin()->create(['active' => false]))->getJson('/api/test/admin')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
    }

    public function test_guest_is_asked_to_log_in(): void
    {
        $this->getJson('/api/test/admin')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Inicia sesión para continuar.');
    }
}
