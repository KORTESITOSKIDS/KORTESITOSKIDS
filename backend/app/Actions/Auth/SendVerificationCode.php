<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Mail\Auth\VerificationCode\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendVerificationCode
{
    public const EXPIRES_MINUTES = 15;

    public const COOLDOWN_MINUTES = 5;

    public const DAILY_LIMIT_PER_USER = 5;

    // Brevo free plan: 300 emails a day.
    public const DAILY_LIMIT_TOTAL = 250;

    private const TIMEZONE = 'America/Bogota';

    public function handle(User $user): void
    {
        if ($reason = $this->blockedReason($user)) {
            throw new ApiException(429, $reason);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            DB::transaction(function () use ($user, $code) {
                $user->emailVerificationCodes()->create([
                    'code_hash' => Hash::make($code),
                    'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
                ]);

                Mail::to($user)->send(new VerificationCodeMail($code));
            });
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw new ApiException(500, 'No pudimos enviar el código. Inténtalo de nuevo en unos minutos.');
        }
    }

    public function blockedReason(User $user): ?string
    {
        if ($reason = $this->dailyLimitReason($user)) {
            return $reason;
        }

        $wait = $this->secondsUntilCooldownEnds($user);
        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);

            return "Espera {$minutes} ".($minutes === 1 ? 'minuto' : 'minutos').' para pedir otro código.';
        }

        return null;
    }

    /** @return array{email: string, resend_in: int|null} */
    public function state(User $user): array
    {
        return [
            'email' => $user->email,
            'resend_in' => $this->dailyLimitReason($user) ? null : $this->secondsUntilCooldownEnds($user),
        ];
    }

    private function dailyLimitReason(User $user): ?string
    {
        $startOfDay = $this->startOfDay();

        if ($user->emailVerificationCodes()->where('created_at', '>=', $startOfDay)->count() >= self::DAILY_LIMIT_PER_USER) {
            return 'Llegaste al límite de códigos por hoy. Inténtalo mañana.';
        }

        if (EmailVerificationCode::where('created_at', '>=', $startOfDay)->count() >= self::DAILY_LIMIT_TOTAL) {
            return 'Hoy no podemos enviar más códigos. Inténtalo mañana.';
        }

        return null;
    }

    private function secondsUntilCooldownEnds(User $user): int
    {
        $last = $user->latestVerificationCode();
        if (! $last) {
            return 0;
        }

        $availableAt = $last->created_at->copy()->addMinutes(self::COOLDOWN_MINUTES);

        return max(0, (int) ceil(now()->diffInSeconds($availableAt, false)));
    }

    private function startOfDay(): Carbon
    {
        return now(self::TIMEZONE)->startOfDay()->utc();
    }
}
