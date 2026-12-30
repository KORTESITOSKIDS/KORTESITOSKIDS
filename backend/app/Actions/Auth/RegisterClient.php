<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterClient
{
    public const SESSION_KEY = 'auth.pending_registration';

    public function __construct(private readonly StartEmailVerification $verification) {}

    /**
     * An unverified account is not changed: its new data waits in this session until the code is entered here.
     *
     * @return array{sent: bool, verification: array{email: string, resend_in: int|null}}
     */
    public function handle(Request $request, array $data): array
    {
        return DB::transaction(function () use ($request, $data) {
            $user = User::where('email', $data['email'])->first();
            $pending = $user ? [
                'user_id' => $user->id,
                ...Arr::only($data, ['name', 'phone_country_id', 'phone']),
                'password' => Hash::make($data['password']),
                'terms_accepted_at' => now()->toIso8601String(),
            ] : null;

            if (! $user) {
                $user = new User($data);
                $user->terms_accepted_at = now();
                $user->save();
            }

            $result = $this->verification->handle($request, $user);
            $pending
                ? $request->session()->put(self::SESSION_KEY, $pending)
                : $request->session()->forget(self::SESSION_KEY);

            return $result;
        });
    }

    // The data this session left for this account, if any.
    public function pending(Request $request, User $user): array
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        return ($pending['user_id'] ?? null) === $user->id ? Arr::except($pending, 'user_id') : [];
    }
}
