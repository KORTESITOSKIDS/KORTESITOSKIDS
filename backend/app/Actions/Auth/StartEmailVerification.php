<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;

class StartEmailVerification
{
    public const SESSION_KEY = 'auth.verification_user_id';

    public function __construct(private readonly SendVerificationCode $sender) {}

    /** @return array{sent: bool, verification: array{email: string, resend_in: int|null}} */
    public function handle(Request $request, User $user): array
    {
        $sent = false;
        if (! $this->sender->blockedReason($user)) {
            $this->sender->handle($user);
            $sent = true;
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $user->id);

        return ['sent' => $sent, 'verification' => $this->sender->state($user)];
    }
}
