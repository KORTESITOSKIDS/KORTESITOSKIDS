<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvitationPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = $this->role === Role::Worker ? $this->user->worker?->workerType : null;

        return [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'role' => $this->role->value,
            'worker_type' => $type ? ['code' => $type->code, 'name' => $type->name] : null,
            'client_account' => $this->isClientAccount(),
            'needs_phone' => $this->needsPhone(),
            'needs_password' => $this->needsPassword(),
            'expires_at' => $this->expires_at->toJSON(),
        ];
    }
}
