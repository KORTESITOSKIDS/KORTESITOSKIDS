<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterGoogleClient
{
    public function __construct(private readonly StartGoogleRegistration $registration) {}

    // Reuses an unverified client account with the same email and drops its old password.
    public function handle(Request $request, array $data): User
    {
        $identity = $this->registration->pending($request)
            ?? throw new ApiException(404, 'Tu registro con Google venció. Toca «Continuar con Google» otra vez.');

        $this->registration->ensureAvailable($identity);

        $user = DB::transaction(function () use ($identity, $data) {
            $user = User::query()->where('email', $identity->email)->first() ?? new User;
            $user->fill([...$data, 'email' => $identity->email, 'password' => null]);
            $user->google_id = $identity->id;
            $user->avatar = $identity->avatar ?? $user->avatar;
            $user->email_verified_at = now();
            $user->terms_accepted_at = now();
            $user->save();

            return $user;
        });

        $request->session()->forget(StartGoogleRegistration::SESSION_KEY);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $user;
    }
}
