<?php

namespace App\Actions\Workers;

use App\Exceptions\ApiException;
use App\Models\StaffInvitation;

class FindInvitation
{
    public function handle(string $code, bool $lock = false): StaffInvitation
    {
        $invitation = StaffInvitation::query()
            ->where('code_hash', hash('sha256', $code))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if (! $invitation?->isPending()) {
            throw new ApiException(422, 'El enlace no es válido o ya se usó. Si ya creaste tu cuenta, inicia sesión.');
        }

        if ($invitation->isExpired()) {
            throw new ApiException(422, 'El enlace venció. Pide al administrador que te lo reenvíe.');
        }

        return $invitation;
    }
}
