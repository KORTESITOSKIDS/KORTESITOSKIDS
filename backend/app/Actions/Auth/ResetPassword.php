<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPassword
{
    // An account created with Google has no password yet: this link also creates its first one.
    public function handle(array $data): void
    {
        $status = Password::broker()->reset($data, function (User $user, string $password) {
            if (! $user->active) {
                throw new ApiException(403, 'Tu cuenta está desactivada.');
            }

            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw new ApiException(422, 'El enlace venció o ya se usó. Pide uno nuevo.');
        }
    }
}
