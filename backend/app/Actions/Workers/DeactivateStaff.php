<?php

namespace App\Actions\Workers;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeactivateStaff
{
    public function __construct(private readonly CancelInvitation $cancelInvitation) {}

    // The account and its history stay; the role middleware turns it away on its next request.
    // Without an admin, the change comes from the console.
    public function handle(User $member, ?User $admin): User
    {
        if ($member->is($admin)) {
            throw new ApiException(409, 'No puedes desactivar tu propia cuenta.');
        }

        if ($member->pendingInvitation()) {
            throw new ApiException(409, 'Esta persona todavía no acepta su invitación. Puedes cancelarla.');
        }

        return DB::transaction(function () use ($member, $admin) {
            if ($member->role === Role::Admin) {
                // Locks every active admin, so two admins can't turn each other off at once.
                $activeAdmins = User::query()->where('role', Role::Admin)->where('active', true)
                    ->lockForUpdate()->pluck('id');

                if ($activeAdmins->diff([$member->id])->isEmpty()) {
                    throw new ApiException(409, 'Debe quedar al menos un administrador activo.');
                }
            }

            $member->forceFill(['active' => false, 'updated_by' => $admin?->id])->save();

            StaffInvitation::query()->where('invited_by', $member->id)->whereNull('accepted_at')->lockForUpdate()->get()
                ->each(fn (StaffInvitation $invitation) => $this->cancelInvitation->handle($invitation));

            return $member;
        });
    }
}
