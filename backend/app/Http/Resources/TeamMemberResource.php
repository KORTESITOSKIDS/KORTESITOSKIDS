<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $invitation = $this->pendingInvitation();
        $type = $this->worker?->workerType;
        $role = $invitation?->role ?? $this->role;
        $status = $this->teamStatus();
        // Only workers who still come in have a schedule to fix.
        $schedule = $role === Role::Worker && $this->worker && $status !== 'inactive' ? $this->worker->scheduleState() : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'role' => $role->value,
            'status' => $status,
            'schedule' => $schedule,
            'worker_type' => $type ? ['id' => $type->id, 'code' => $type->code, 'name' => $type->name] : null,
            'invitation' => $invitation ? [
                'id' => $invitation->id,
                'client_account' => $invitation->isClientAccount(),
                'expires_at' => $invitation->expires_at->toJSON(),
                'last_sent_at' => $invitation->last_sent_at->toJSON(),
            ] : null,
        ];
    }
}
