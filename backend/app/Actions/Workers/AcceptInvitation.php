<?php

namespace App\Actions\Workers;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    public function __construct(private readonly FindInvitation $findInvitation) {}

    /**
     * Turns the account on with the invited role; the link proves the email belongs to the person.
     *
     * @param  array{code: string, phone_country_id?: int, phone?: string, password?: string}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $invitation = $this->findInvitation->handle($data['code'], lock: true);
            $user = $invitation->user;

            if ($invitation->isClientAccount() && ! $user->active) {
                throw new ApiException(403, 'Tu cuenta está desactivada.');
            }

            $user->forceFill([
                ...Arr::only($data, ['phone_country_id', 'phone', 'password']),
                'role' => $invitation->role,
                'active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'terms_accepted_at' => now(),
            ])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }
}
