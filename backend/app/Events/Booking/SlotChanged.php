<?php

namespace App\Events\Booking;

use App\Models\Appointment;
use App\Support\BusinessTime;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

// A worker's time that became "held", "booked" or "free", for every screen looking at that day.
class SlotChanged implements ShouldBroadcastNow
{
    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $state,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('booking.'.BusinessTime::dateOf($this->appointment->starts_at));
    }

    public function broadcastAs(): string
    {
        return 'slot.changed';
    }

    // The channel is public: no names, phones, emails or ids.
    public function broadcastWith(): array
    {
        return [
            'worker_id' => $this->appointment->worker_id,
            'starts_at' => $this->appointment->starts_at->toJSON(),
            'ends_at' => $this->appointment->ends_at->toJSON(),
            'state' => $this->state,
            'hold_expires_at' => $this->state === 'held' ? $this->appointment->hold_expires_at->toJSON() : null,
        ];
    }
}
