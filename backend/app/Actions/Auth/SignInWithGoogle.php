<?php

namespace App\Actions\Auth;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Integrations\Google\GoogleIdentity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SignInWithGoogle
{
    // Only existing accounts get in: creating one is the register's job.
    public function handle(Request $request, GoogleIdentity $identity): User
    {
        $user = User::query()->where('google_id', $identity->id)->first() ?? $this->accountForEmail($identity);

        // Team accounts are run by the salon: Google neither signs them in nor changes their photo.
        if ($user->role !== Role::Client) {
            throw new ApiException(403, 'Las cuentas del equipo entran con correo y contraseña.');
        }

        if (! $user->active) {
            throw new ApiException(403, 'Tu cuenta está desactivada.');
        }

        $dirty = false;

        if ($user->google_id === null) {
            $user->google_id = $identity->id;
            $user->email_verified_at ??= now();
            $dirty = true;
        }

        if ($identity->avatar !== null && $user->avatar !== $identity->avatar) {
            $user->avatar = $identity->avatar;
            $dirty = true;
        }

        if ($dirty) {
            $user->save();
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $user;
    }

    private function accountForEmail(GoogleIdentity $identity): User
    {
        $user = User::query()->where('email', $identity->email)->first();

        if (! $user?->isRegistered()) {
            throw new ApiException(404, 'Aún no estás registrado.');
        }
        // Team accounts all get the same answer from handle().
        if ($user->role !== Role::Client) {
            return $user;
        }
        if ($user->google_id !== null) {
            throw new ApiException(409, 'Esta cuenta ya está vinculada a otra cuenta de Google.');
        }
        if (! $identity->ownsEmail()) {
            throw new ApiException(409, 'Ya tienes una cuenta con este correo. Inicia sesión con tu contraseña.');
        }

        return $user;
    }
}
