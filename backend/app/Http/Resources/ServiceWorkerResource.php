<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class ServiceWorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'avatar' => $this->user->avatar,
            'assignable' => $this->user->active && $this->user->role === Role::Worker,
            'worker_type' => [
                'id' => $this->workerType->id,
                'code' => $this->workerType->code,
                'name' => $this->workerType->name,
            ],
            'assignment' => $this->whenPivotLoaded('service_worker', fn () => [
                'updated_by' => $this->pivot->updated_by,
                'updated_at' => Carbon::parse($this->pivot->updated_at)->toJSON(),
            ]),
        ];
    }
}
