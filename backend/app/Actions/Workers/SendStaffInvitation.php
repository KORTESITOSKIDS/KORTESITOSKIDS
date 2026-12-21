<?php

namespace App\Actions\Workers;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Mail\Workers\WorkerAccessGranted\WorkerAccessGrantedMail;
use App\Mail\Workers\WorkerInvitation\WorkerInvitationMail;
use App\Models\StaffInvitation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendStaffInvitation
{
    public const LINK_HOURS = 48;

    public const DAILY_LIMIT_PER_EMAIL = 3;

    // Brevo free plan: 300 emails a day; 250 are for verification codes and 40 for password links.
    public const DAILY_LIMIT_TOTAL = 10;

    /**
     * Saves a new code and emails its link; the previous link stops working.
     * Call it inside a transaction so a failed email leaves nothing saved.
     */
    public function handle(StaffInvitation $invitation): void
    {
        $user = $invitation->user;
        $this->ensureCanSend($user->email);

        $code = bin2hex(random_bytes(32));
        $invitation->forceFill([
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addHours(self::LINK_HOURS),
            'last_sent_at' => now(),
        ])->save();

        $url = config('app.frontend_url').'/invitation?'.http_build_query(['code' => $code]);
        $roleLabel = $invitation->role === Role::Admin ? 'administrador' : mb_strtolower((string) $user->worker?->workerType?->name);
        $inviter = $invitation->invitedBy?->name ?? 'El equipo de Kortesitos Kids';
        $mail = $user->role === Role::Client
            ? new WorkerAccessGrantedMail($user->name, $roleLabel, $inviter, $url)
            : new WorkerInvitationMail($user->name, $roleLabel, $inviter, $url);

        try {
            Mail::to($user)->send($mail);
        } catch (TransportExceptionInterface $e) {
            report($e);

            throw new ApiException(500, 'No pudimos enviar la invitación. Inténtalo de nuevo en unos minutos.');
        }

        $this->count($this->emailKey($user->email));
        $this->countForToday();
    }

    public function ensureCanSend(string $email): void
    {
        if (Cache::get($this->emailKey($email), 0) >= self::DAILY_LIMIT_PER_EMAIL) {
            throw new ApiException(429, 'Ya enviamos '.self::DAILY_LIMIT_PER_EMAIL." invitaciones a {$email} hoy. Podrás reenviar mañana.");
        }

        if (Cache::get($this->totalKey(), 0) >= self::DAILY_LIMIT_TOTAL) {
            throw new ApiException(429, 'Hoy ya enviamos las '.self::DAILY_LIMIT_TOTAL.' invitaciones del día. Podrás invitar mañana.');
        }
    }

    // Other team emails (the notice to admins) use the same daily budget.
    public function countForToday(): void
    {
        $this->count($this->totalKey());
    }

    private function count(string $key): void
    {
        Cache::add($key, 0, $this->endOfDay());
        Cache::increment($key);
    }

    private function emailKey(string $email): string
    {
        return 'staff-invitations:'.$this->today().':'.hash('sha256', mb_strtolower($email));
    }

    private function totalKey(): string
    {
        return 'staff-invitations:'.$this->today().':total';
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
