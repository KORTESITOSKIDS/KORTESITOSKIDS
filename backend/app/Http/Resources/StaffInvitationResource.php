<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffInvitationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = $this->role === Role::Worker ? $this->user->worker?->workerType : null;

        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'client_account' => $this->user->role === Role::Client,
            'worker_type' => $type ? ['id' => $type->id, 'code' => $type->code, 'name' => $type->name] : null,
            'expires_at' => $this->expires_at->toJSON(),
            'last_sent_at' => $this->last_sent_at->toJSON(),
        ];
    }
}
