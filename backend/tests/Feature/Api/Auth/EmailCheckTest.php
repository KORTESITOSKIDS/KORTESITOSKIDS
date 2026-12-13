<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
    }

    public function test_a_new_email_is_available(): void
    {
        $this->postJson('/api/auth/email-check', ['email' => 'ana@example.com'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonPath('message', 'El correo está disponible.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_registered_email_is_not_available(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/email-check', ['email' => ' ANA@example.com '])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El correo ya está registrado.')
            ->assertJsonPath('errors.email.0', 'El correo ya está registrado.');
    }

    public function test_an_unverified_client_email_is_available(): void
    {
        User::factory()->unverified()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/email-check', ['email' => 'ana@example.com'])->assertOk();
    }

    public function test_an_unverified_staff_email_is_not_available(): void
    {
        User::factory()->admin()->unverified()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/email-check', ['email' => 'ana@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'El correo ya está registrado.');
    }

    public function test_the_email_must_be_valid(): void
    {
        $this->postJson('/api/auth/email-check', ['email' => 'ana'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'El correo no es válido.');
    }

    public function test_one_connection_can_check_ten_emails_a_minute(): void
    {
        foreach (range(1, 10) as $i) {
            $this->postJson('/api/auth/email-check', ['email' => "ana{$i}@example.com"])->assertOk();
        }

        $this->postJson('/api/auth/email-check', ['email' => 'ana11@example.com'])->assertStatus(429);
    }

    public function test_logged_in_user_cannot_check_emails(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/auth/email-check', ['email' => 'ana@example.com'])
            ->assertConflict();
    }
}
