<?php

namespace App\Actions\Workers;

use App\Exceptions\ApiException;
use App\Models\User;

class ReactivateStaff
{
    // Comes back with the same data, type and services it had. Without an admin, the change comes from the console.
    public function handle(User $member, ?User $admin): User
    {
        if ($member->pendingInvitation()) {
            throw new ApiException(409, 'Esta persona todavía no acepta su invitación. Puedes reenviarla.');
        }

        $member->forceFill(['active' => true, 'updated_by' => $admin?->id])->save();

        return $member;
    }
}
