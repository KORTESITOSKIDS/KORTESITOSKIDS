<?php

namespace Tests\Feature\Api\Workers;

use App\Mail\Workers\WorkerInvitation\WorkerInvitationMail;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResendInvitationTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    public function test_resending_sends_a_new_link_and_the_old_one_stops_working(): void
    {
        $id = $this->invite()->json('data.id');
        $oldHash = StaffInvitation::query()->findOrFail($id)->code_hash;
        $this->travel(5)->hours();

        $this->putJson(self::ENDPOINT.'/'.$id)
            ->assertOk()
            ->assertJsonPath('message', 'Reenviamos la invitación a laura@correo.com.')
            ->assertJsonPath('data.expires_at', now()->addHours(48)->toJSON())
            ->assertJsonPath('data.last_sent_at', now()->toJSON());

        $invitation = StaffInvitation::query()->findOrFail($id);
        $this->assertNotSame($oldHash, $invitation->code_hash);
        Mail::assertSent(WorkerInvitationMail::class, 2);
        Mail::assertSent(WorkerInvitationMail::class, fn ($mail) => hash('sha256', $this->codeFrom($mail->url)) === $invitation->code_hash);
    }

    public function test_one_person_gets_at_most_three_emails_a_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 23:40', 'America/Bogota'));
        $id = $this->invite()->json('data.id');
        $this->putJson(self::ENDPOINT.'/'.$id)->assertOk();
        $this->putJson(self::ENDPOINT.'/'.$id)->assertOk();
        $hash = StaffInvitation::query()->findOrFail($id)->code_hash;

        $this->putJson(self::ENDPOINT.'/'.$id)->assertStatus(429)
            ->assertJsonPath('message', 'Ya enviamos 3 invitaciones a laura@correo.com hoy. Podrás reenviar mañana.');
        $this->assertSame($hash, StaffInvitation::query()->findOrFail($id)->code_hash);
        Mail::assertSentCount(3);

        $this->travelTo(Carbon::parse('2026-12-11 00:05', 'America/Bogota'));
        $this->putJson(self::ENDPOINT.'/'.$id)->assertOk();
    }

    public function test_an_accepted_invitation_cannot_be_resent(): void
    {
        $id = $this->invite()->json('data.id');
        StaffInvitation::query()->whereKey($id)->update(['accepted_at' => now()]);

        $this->putJson(self::ENDPOINT.'/'.$id)->assertStatus(409)
            ->assertJsonPath('message', 'Esta invitación ya fue aceptada.');
        Mail::assertSentCount(1);
    }

    public function test_only_admins_can_resend_and_unknown_invitations_are_not_found(): void
    {
        $id = $this->invite()->json('data.id');

        $this->actingAs(User::factory()->worker()->create())->putJson(self::ENDPOINT.'/'.$id)->assertForbidden();
        $this->actingAs($this->admin)->putJson(self::ENDPOINT.'/'.Str::uuid())->assertNotFound();
        Mail::assertSentCount(1);
    }
}
