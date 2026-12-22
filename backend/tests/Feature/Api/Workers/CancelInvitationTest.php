<?php

namespace Tests\Feature\Api\Workers;

use App\Actions\Workers\AcceptInvitation;
use App\Actions\Workers\CancelInvitation;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CancelInvitationTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    public function test_canceling_removes_the_account_the_invitation_created(): void
    {
        $id = $this->invite(['email' => 'carlos@corre.com'])->json('data.id');

        $this->deleteJson(self::ENDPOINT.'/'.$id)
            ->assertOk()
            ->assertJsonPath('message', 'Cancelamos la invitación.')
            ->assertJsonMissingPath('data');

        $this->assertDatabaseMissing('users', ['email' => 'carlos@corre.com']);
        $this->assertSame(0, Worker::query()->count());
        $this->assertSame(0, StaffInvitation::query()->count());

        $this->invite(['email' => 'carlos@correo.com'])->assertCreated();
    }

    public function test_canceling_keeps_a_client_as_a_client(): void
    {
        $client = User::factory()->create(['email' => 'camila@correo.com']);
        $id = $this->invite(['email' => 'camila@correo.com'])->json('data.id');

        $this->deleteJson(self::ENDPOINT.'/'.$id)->assertOk();

        $client->refresh();
        $this->assertSame(Role::Client, $client->role);
        $this->assertTrue($client->active);
        $this->assertNull($client->worker);
        $this->assertNull($client->staffInvitation);
    }

    public function test_canceling_does_not_reset_the_daily_limit(): void
    {
        $id = $this->invite()->json('data.id');
        $this->putJson(self::ENDPOINT.'/'.$id)->assertOk();
        $this->putJson(self::ENDPOINT.'/'.$id)->assertOk();
        $this->deleteJson(self::ENDPOINT.'/'.$id)->assertOk();

        $this->invite()->assertStatus(429);
        $this->assertDatabaseMissing('users', ['email' => 'laura@correo.com']);
        Mail::assertSentCount(3);
    }

    public function test_an_accepted_invitation_cannot_be_canceled(): void
    {
        $id = $this->invite()->json('data.id');
        StaffInvitation::query()->whereKey($id)->update(['accepted_at' => now()]);

        $this->deleteJson(self::ENDPOINT.'/'.$id)->assertStatus(409);
        $this->assertDatabaseHas('users', ['email' => 'laura@correo.com']);
    }

    public function test_a_cancel_that_arrives_after_the_acceptance_keeps_the_account(): void
    {
        $code = $this->invitationCode();
        $loaded = StaffInvitation::query()->sole();
        app(AcceptInvitation::class)->handle(['code' => $code, 'phone_country_id' => $this->colombia(), 'phone' => '3001234567', 'password' => 'tijeras-azules']);

        try {
            app(CancelInvitation::class)->handle($loaded);
            $this->fail('The cancel should have been refused.');
        } catch (ApiException $e) {
            $this->assertSame(409, $e->getStatusCode());
            $this->assertSame('Esta invitación ya fue aceptada.', $e->getMessage());
        }

        $laura = User::query()->where('email', 'laura@correo.com')->firstOrFail();
        $this->assertTrue($laura->active);
        $this->assertNotNull($laura->worker);
        $this->assertNotNull($laura->staffInvitation->accepted_at);
    }

    public function test_only_admins_can_cancel(): void
    {
        $id = $this->invite()->json('data.id');

        $this->actingAs(User::factory()->worker()->create())->deleteJson(self::ENDPOINT.'/'.$id)->assertForbidden();
        $this->assertSame(1, StaffInvitation::query()->count());
    }
}
