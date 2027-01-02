<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// One start time of a day, in UTC; it never says who holds or booked it.
class BookingSlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'starts_at' => $this->resource['starts_at']->toJSON(),
            'ends_at' => $this->resource['ends_at']->toJSON(),
            'state' => $this->resource['state'],
            'hold_expires_at' => $this->resource['hold_expires_at']?->toJSON(),
        ];
    }
}
