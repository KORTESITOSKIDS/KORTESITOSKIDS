<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VerifyEmailCode
{
    public const MAX_ATTEMPTS = 5;

    private const EXPIRED = 'expired';

    private const VERIFIED = 'verified';

    public function handle(User $user, string $code, array $registration = []): void
    {
        $result = DB::transaction(function () use ($user, $code, $registration) {
            $record = $user->emailVerificationCodes()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $record || ! $record->isUsable()) {
                return self::EXPIRED;
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return 0;
            }

            if (! Hash::check($code, $record->code_hash)) {
                $record->increment('attempts');

                return self::MAX_ATTEMPTS - $record->attempts;
            }

            $record->forceFill(['used_at' => now()])->save();
            $user->forceFill([...$registration, 'email_verified_at' => now()])->save();

            return self::VERIFIED;
        });

        match ($result) {
            self::VERIFIED => null,
            self::EXPIRED => throw ValidationException::withMessages(['code' => 'El código venció. Pide uno nuevo.']),
            0 => throw new ApiException(429, 'Usaste todos los intentos. Pide un código nuevo.'),
            1 => throw ValidationException::withMessages(['code' => 'El código no es correcto. Te queda 1 intento.']),
            default => throw ValidationException::withMessages(['code' => "El código no es correcto. Te quedan {$result} intentos."]),
        };
    }
}
