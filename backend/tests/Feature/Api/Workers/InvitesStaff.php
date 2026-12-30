<?php

namespace Tests\Feature\Api\Workers;

use App\Actions\Workers\InviteStaff;
use App\Mail\Workers\WorkerInvitation\WorkerInvitationMail;
use App\Models\Country;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

trait InvitesStaff
{
    private const ENDPOINT = '/api/admin/workers/invitations';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-10 15:00', 'America/Bogota'));
        $this->admin = User::factory()->admin()->create(['name' => 'Ana Admin']);
    }

    private function invite(array $overrides = []): TestResponse
    {
        return $this->fromFrontend()->actingAs($this->admin)->postJson(self::ENDPOINT, [
            'name' => 'Laura Gómez',
            'email' => 'laura@correo.com',
            'role' => 'worker',
            'worker_type_id' => $this->hairdresser()->id,
            ...$overrides,
        ]);
    }

    private function hairdresser(): WorkerType
    {
        return WorkerType::query()->where('code', 'hairdresser')->firstOrFail();
    }

    // Invites without going through the panel, so the test keeps no admin session.
    private function invitationCode(array $overrides = [], string $mail = WorkerInvitationMail::class): string
    {
        app(InviteStaff::class)->handle([
            'name' => 'Laura Gómez',
            'email' => 'laura@correo.com',
            'role' => 'worker',
            'worker_type_id' => $this->hairdresser()->id,
            ...$overrides,
        ], $this->admin);

        return $this->codeFrom(Mail::sent($mail)->last()->url);
    }

    // Someone who already accepted, as the panel leaves them.
    private function hiredWorker(array $attributes = []): User
    {
        $user = User::factory()->worker()->create(['name' => 'Laura Gómez', ...$attributes]);
        $user->worker()->forceCreate(['worker_type_id' => $this->hairdresser()->id]);

        return $user;
    }

    private function colombia(): int
    {
        return Country::query()->where('iso_code', 'CO')->value('id');
    }

    private function codeFrom(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $query['code'];
    }
}
