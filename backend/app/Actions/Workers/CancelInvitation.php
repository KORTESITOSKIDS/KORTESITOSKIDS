<?php

namespace App\Actions\Workers;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\StaffInvitation;
use Illuminate\Support\Facades\DB;

class CancelInvitation
{
    // A client keeps its account; an account created by the invitation is removed.
    public function handle(StaffInvitation $invitation): void
    {
        DB::transaction(function () use ($invitation) {
            $invitation = StaffInvitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $invitation->isPending()) {
                throw new ApiException(409, 'Esta invitación ya fue aceptada.');
            }

            $user = $invitation->user;
            $user->worker()->delete();

            if ($user->role === Role::Client) {
                $invitation->delete();

                return;
            }

            $user->delete();
        });
    }
}
