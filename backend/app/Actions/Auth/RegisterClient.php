<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterClient
{
    public function __construct(private readonly StartEmailVerification $verification) {}

    /**
     * Reuses an unverified client account with the same email.
     *
     * @return array{sent: bool, verification: array{email: string, resend_in: int|null}}
     */
    public function handle(Request $request, array $data): array
    {
        return DB::transaction(function () use ($request, $data) {
            $user = User::where('email', $data['email'])->first() ?? new User;
            $user->fill($data);
            $user->terms_accepted_at = now();
            $user->save();

            return $this->verification->handle($request, $user);
        });
    }
}
