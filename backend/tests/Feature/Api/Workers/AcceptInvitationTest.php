<?php

namespace Tests\Feature\Api\Workers;

use App\Enums\Role;
use App\Mail\Workers\WorkerAccessGranted\WorkerAccessGrantedMail;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AcceptInvitationTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const ACCEPT = '/api/invitation';

    private function accept(string $code, array $overrides = []): TestResponse
    {
        return $this->fromFrontend()->putJson(self::ACCEPT, [
            'code' => $code,
            'phone_country_id' => $this->colombia(),
            'phone' => '300 123 4567',
            'password' => 'tijeras-azules',
            'password_confirmation' => 'tijeras-azules',
            'terms' => true,
            ...$overrides,
        ]);
    }

    public function test_a_new_worker_turns_the_account_on_and_lands_in_the_panel(): void
    {
        $code = $this->invitationCode();

        $this->accept($code)
            ->assertOk()
            ->assertJsonPath('message', 'Te damos la bienvenida al equipo.')
            ->assertJsonPath('data.role', 'worker')
            ->assertJsonPath('data.email', 'laura@correo.com')
            ->assertJsonPath('data.phone.number', '3001234567')
            ->assertJsonPath('data.has_password', true);

        $laura = User::query()->where('email', 'laura@correo.com')->firstOrFail();
        $this->assertTrue($laura->active);
        $this->assertTrue(Hash::check('tijeras-azules', $laura->password));
        $this->assertTrue($laura->email_verified_at->equalTo(now()));
        $this->assertTrue($laura->terms_accepted_at->equalTo(now()));
        $this->assertTrue($laura->staffInvitation->accepted_at->equalTo(now()));
        $this->assertAuthenticatedAs($laura, 'web');
        $this->getJson('/api/auth/session')->assertOk()->assertJsonPath('data.role', 'worker');

        $this->accept($code)->assertUnprocessable()
            ->assertJsonPath('message', 'El enlace no es válido o ya se usó. Si ya creaste tu cuenta, inicia sesión.');
    }

    public function test_an_invited_admin_lands_with_the_admin_role(): void
    {
        $code = $this->invitationCode(['email' => 'maria@correo.com', 'role' => 'admin', 'worker_type_id' => null]);

        $this->accept($code)->assertOk()->assertJsonPath('data.role', 'admin');
        $this->assertSame(Role::Admin, User::query()->where('email', 'maria@correo.com')->value('role'));
    }

    public function test_a_client_keeps_its_password_and_whatsapp(): void
    {
        $camila = User::factory()->create(['email' => 'camila@correo.com', 'phone' => '3109876543']);
        $code = $this->invitationCode(['email' => 'camila@correo.com'], WorkerAccessGrantedMail::class);

        $this->fromFrontend()->putJson(self::ACCEPT, ['code' => $code, 'password' => 'x', 'terms' => true])
            ->assertOk()
            ->assertJsonPath('data.role', 'worker');

        $camila->refresh();
        $this->assertSame(Role::Worker, $camila->role);
        $this->assertTrue(Hash::check('password', $camila->password));
        $this->assertSame('3109876543', $camila->phone);
        $this->assertAuthenticatedAs($camila, 'web');
    }

    public function test_a_client_without_a_password_creates_one(): void
    {
        User::factory()->create(['email' => 'google@correo.com', 'password' => null]);
        $code = $this->invitationCode(['email' => 'google@correo.com'], WorkerAccessGrantedMail::class);

        $this->fromFrontend()->putJson(self::ACCEPT, ['code' => $code, 'terms' => true])->assertUnprocessable()
            ->assertJsonPath('message', 'Escribe la contraseña.');
        $this->accept($code, ['phone' => null, 'phone_country_id' => null])->assertOk();

        $this->assertTrue(Hash::check('tijeras-azules', User::query()->where('email', 'google@correo.com')->value('password')));
    }

    public function test_the_form_is_validated_and_nothing_changes_on_error(): void
    {
        $code = $this->invitationCode();

        $this->accept($code, ['password' => 'corta12', 'password_confirmation' => 'corta12'])->assertUnprocessable()
            ->assertJsonPath('message', 'La contraseña debe tener al menos 8 caracteres.');
        $long = str_repeat('a', 65);
        $this->accept($code, ['password' => $long, 'password_confirmation' => $long])->assertUnprocessable()
            ->assertJsonPath('message', 'La contraseña no puede tener más de 64 caracteres.');
        $this->accept($code, ['password_confirmation' => 'otra-clave-1'])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
        $this->accept($code, ['phone' => ''])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->accept($code, ['terms' => false])->assertUnprocessable()->assertJsonValidationErrors('terms');

        $long = str_repeat('a', 64);
        $this->assertFalse(User::query()->where('email', 'laura@correo.com')->value('active'));
        $this->assertTrue(StaffInvitation::query()->sole()->isPending());
        $this->accept($code, ['password' => $long, 'password_confirmation' => $long])->assertOk();
    }

    public function test_a_bad_link_is_reported_before_the_form(): void
    {
        $this->fromFrontend()->putJson(self::ACCEPT, ['code' => 'no-existe'])->assertUnprocessable()
            ->assertJsonPath('message', 'El enlace no es válido o ya se usó. Si ya creaste tu cuenta, inicia sesión.')
            ->assertJsonMissingPath('errors');

        $code = $this->invitationCode();
        $this->travel(49)->hours();
        $this->accept($code)->assertUnprocessable()
            ->assertJsonPath('message', 'El enlace venció. Pide al administrador que te lo reenvíe.');
        $this->assertFalse(User::query()->where('email', 'laura@correo.com')->value('active'));
    }

    public function test_a_deactivated_client_cannot_accept(): void
    {
        User::factory()->create(['email' => 'camila@correo.com', 'active' => false]);
        $code = $this->invitationCode(['email' => 'camila@correo.com'], WorkerAccessGrantedMail::class);

        $this->fromFrontend()->putJson(self::ACCEPT, ['code' => $code, 'terms' => true])->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada.');
        $this->assertSame(Role::Client, User::query()->where('email', 'camila@correo.com')->value('role'));
    }

    public function test_another_open_session_is_replaced(): void
    {
        $code = $this->invitationCode();
        $this->actingAs(User::factory()->create());

        $this->accept($code)->assertOk();

        $this->assertAuthenticatedAs(User::query()->where('email', 'laura@correo.com')->firstOrFail(), 'web');
    }

    public function test_a_client_who_joins_the_team_loses_the_sessions_left_open_elsewhere(): void
    {
        $camila = User::factory()->create(['email' => 'camila@correo.com']);
        $code = $this->invitationCode(['email' => 'camila@correo.com', 'role' => 'admin', 'worker_type_id' => null], WorkerAccessGrantedMail::class);

        $this->fromFrontend()->putJson(self::ACCEPT, ['code' => $code, 'terms' => true])->assertOk();
        $this->getJson('/api/admin/workers')->assertOk();
        $this->assertSame('admin', session('role_web'));

        $this->flushSession();
        $this->withSession(['role_web' => 'client'])->actingAs($camila->fresh())
            ->getJson('/api/admin/workers')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Inicia sesión para continuar.');
        $this->assertGuest('web');
    }

    public function test_the_sessions_of_other_people_keep_working(): void
    {
        $this->accept($this->invitationCode())->assertOk();
        $marcela = User::factory()->admin()->create();

        $this->flushSession();
        $this->withSession(['role_web' => 'admin'])->actingAs($marcela)->getJson('/api/admin/workers')->assertOk();
        $this->assertAuthenticatedAs($marcela, 'web');
    }

    public function test_a_session_opened_before_this_check_keeps_working_and_is_marked(): void
    {
        $andres = User::factory()->worker()->create();

        $this->fromFrontend()->actingAs($andres)->getJson('/api/auth/session')->assertOk();

        $this->assertSame('worker', session('role_web'));
    }
}
