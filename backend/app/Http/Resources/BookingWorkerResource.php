<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// What a client sees of a worker while booking; only a photo the salon uploaded, never one from Google.
class BookingWorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'avatar' => $this->user->storedAvatarPath() ? $this->user->avatar : null,
            'worker_type' => ['name' => $this->workerType->name],
        ];
    }
}
