<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Mail\Auth\PasswordReset\PasswordResetMail;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendPasswordResetLink
{
    // Wait before the 2nd and the 3rd link of the day; there is no 4th.
    public const WAIT_MINUTES = [5, 30];

    // Brevo free plan: 300 emails a day, 250 of them kept for verification codes.
    public const DAILY_LIMIT_TOTAL = 40;

    /**
     * Every email gets the same answer and the same limits, so nobody learns which ones have an account.
     *
     * @return int|null seconds until another link can be asked for; null when none is left today
     */
    public function handle(string $email): ?int
    {
        $requests = Cache::get($this->key($email), []);
        if ($reason = $this->blockedReason($requests)) {
            throw new ApiException(429, $reason);
        }

        $user = User::query()->where('email', $email)->first();
        if ($user?->active && $user->isRegistered()) {
            $this->send($user);
        }

        $requests[] = now()->getTimestamp();
        Cache::put($this->key($email), $requests, $this->endOfDay());

        return $this->secondsUntilNext($requests);
    }

    private function send(User $user): void
    {
        $token = Password::broker()->createToken($user);
        $url = config('app.frontend_url').'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]);

        try {
            Mail::to($user)->send(new PasswordResetMail($url));
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw new ApiException(500, 'No pudimos enviar el enlace. Inténtalo de nuevo en unos minutos.');
        }

        Cache::add($this->totalKey(), 0, $this->endOfDay());
        Cache::increment($this->totalKey());
    }

    private function blockedReason(array $requests): ?string
    {
        if (Cache::get($this->totalKey(), 0) >= self::DAILY_LIMIT_TOTAL) {
            return 'Hoy no podemos enviar más enlaces. Inténtalo mañana.';
        }

        if ($requests === []) {
            return null;
        }

        $wait = $this->secondsUntilNext($requests);
        if ($wait === null) {
            return 'Ya pediste '.count($requests).' enlaces hoy. Revisa tu correo o inténtalo mañana.';
        }
        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);

            return "Espera {$minutes} ".($minutes === 1 ? 'minuto' : 'minutos').' para pedir otro enlace.';
        }

        return null;
    }

    private function secondsUntilNext(array $requests): ?int
    {
        $sent = count($requests);
        if ($sent > count(self::WAIT_MINUTES)) {
            return null;
        }

        return max(0, end($requests) + self::WAIT_MINUTES[$sent - 1] * 60 - now()->getTimestamp());
    }

    private function key(string $email): string
    {
        return 'password-reset:'.sha1($email).':'.$this->today();
    }

    private function totalKey(): string
    {
        return 'password-reset:total:'.$this->today();
    }

    private function today(): string
    {
        return now(config('app.business_timezone'))->toDateString();
    }

    private function endOfDay(): Carbon
    {
        return now(config('app.business_timezone'))->endOfDay();
    }
}
