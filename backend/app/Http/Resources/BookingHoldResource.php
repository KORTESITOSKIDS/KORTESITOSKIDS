<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// The session's hold: the time it keeps and when it frees up, for the countdown.
class BookingHoldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'starts_at' => $this->starts_at->toJSON(),
            'ends_at' => $this->ends_at->toJSON(),
            'hold_expires_at' => $this->hold_expires_at->toJSON(),
        ];
    }
}
