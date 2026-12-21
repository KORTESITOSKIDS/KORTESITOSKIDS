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
        if (! $invitation->isPending()) {
            throw new ApiException(409, 'Esta invitación ya fue aceptada.');
        }

        DB::transaction(function () use ($invitation) {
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
