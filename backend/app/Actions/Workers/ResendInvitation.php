<?php

namespace App\Actions\Workers;

use App\Exceptions\ApiException;
use App\Models\StaffInvitation;
use Illuminate\Support\Facades\DB;

class ResendInvitation
{
    public function __construct(private readonly SendStaffInvitation $sendInvitation) {}

    public function handle(StaffInvitation $invitation): StaffInvitation
    {
        return DB::transaction(function () use ($invitation) {
            $invitation = StaffInvitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $invitation->isPending()) {
                throw new ApiException(409, 'Esta invitación ya fue aceptada.');
            }

            $this->sendInvitation->handle($invitation);

            return $invitation;
        });
    }
}
