<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// What the client sees once the booking is confirmed; their WhatsApp and email stay out.
class BookingAppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service' => ['slug' => $this->service->slug, 'name' => $this->service->name],
            'worker' => ['id' => $this->worker_id, 'name' => $this->worker->user->name],
            'starts_at' => $this->starts_at->toJSON(),
            'ends_at' => $this->ends_at->toJSON(),
            'duration_min' => $this->duration_min,
            'price' => $this->price,
            'client_name' => $this->client_name,
            'reminder_at' => $this->reminder_at?->toJSON(),
        ];
    }
}
