<?php

namespace App\Actions\Workers;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Mail\Workers\AdminInvited\AdminInvitedMail;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InviteStaff
{
    public function __construct(private readonly SendStaffInvitation $sendInvitation) {}

    /**
     * A new email gets an account that stays off until it accepts; a client keeps its account until then.
     *
     * @param  array{name: string, email: string, role: string, worker_type_id?: string}  $data
     */
    public function handle(array $data, User $admin): StaffInvitation
    {
        $role = Role::from($data['role']);

        try {
            $invitation = DB::transaction(function () use ($data, $role, $admin) {
                $user = $this->account($data, $role, $admin);

                if ($role === Role::Worker) {
                    $user->worker()->forceCreate(['worker_type_id' => $data['worker_type_id'], 'updated_by' => $admin->id]);
                }

                $invitation = $user->staffInvitation()->make(['role' => $role, 'invited_by' => $admin->id]);
                $invitation->setRelation('user', $user)->setRelation('invitedBy', $admin);
                $this->sendInvitation->handle($invitation);

                return $invitation;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException(409, 'Esta persona ya tiene una invitación pendiente. Puedes reenviarla.');
        }

        if ($role === Role::Admin) {
            $this->notifyAdmins($invitation->user, $admin);
        }

        return $invitation;
    }

    private function account(array $data, Role $role, User $admin): User
    {
        $user = User::query()->where('email', $data['email'])->lockForUpdate()->first();

        if ($user?->staffInvitation()->whereNull('accepted_at')->exists()) {
            throw new ApiException(409, 'Esta persona ya tiene una invitación pendiente. Puedes reenviarla.');
        }

        if ($user?->isRegistered()) {
            if ($user->role !== Role::Client) {
                throw new ApiException(409, 'Esta persona ya es parte del equipo. Si está desactivada, reactívala desde su página.');
            }

            return $user;
        }

        // An unverified client never finished signing up, so its account is reused.
        $user ??= new User(['email' => $data['email']]);
        $user->name = $data['name'];
        $user->forceFill([
            'role' => $role,
            'active' => false,
            'password' => null,
            'creation_source' => 'invitation',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ])->save();

        return $user;
    }

    private function notifyAdmins(User $invited, User $admin): void
    {
        $url = config('app.frontend_url').'/admin/workers';

        User::query()->where('role', Role::Admin)->where('active', true)->whereKeyNot($admin->id)
            ->each(function (User $other) use ($invited, $admin, $url) {
                try {
                    Mail::to($other)->send(new AdminInvitedMail($invited->name, $invited->email, $admin->name, $url));
                    $this->sendInvitation->countForToday();
                } catch (TransportExceptionInterface $e) {
                    report($e);
                }
            });
    }
}
