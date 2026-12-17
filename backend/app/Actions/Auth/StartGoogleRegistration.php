<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Integrations\Google\GoogleIdentity;
use App\Models\User;
use Illuminate\Http\Request;

class StartGoogleRegistration
{
    public const SESSION_KEY = 'auth.google_registration';

    private const MINUTES = 30;

    // The Google identity waits in the session while the person fills in steps 2 and 3.
    public function handle(Request $request, GoogleIdentity $identity): void
    {
        $this->ensureAvailable($identity);

        $request->session()->put(self::SESSION_KEY, [
            ...$identity->toArray(),
            'expires_at' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    public function pending(Request $request): ?GoogleIdentity
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! $data || $data['expires_at'] < now()->getTimestamp()) {
            return null;
        }

        return GoogleIdentity::fromArray($data);
    }

    public function ensureAvailable(GoogleIdentity $identity): void
    {
        $taken = User::query()->where('google_id', $identity->id)->exists()
            || User::query()->where('email', $identity->email)->first()?->isRegistered();

        if ($taken) {
            throw new ApiException(409, 'Ya tienes una cuenta con este correo.');
        }
    }
}
