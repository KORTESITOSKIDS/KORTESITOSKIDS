<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Contracts\Session\Session;

class ReleaseHold
{
    public function __construct(private readonly PublishSlotChange $publish) {}

    // Drops the session's hold, if any; a hold that already became an appointment stays. Only a live hold is published.
    public function handle(Session $session): void
    {
        $holdId = $session->pull(HoldSlot::SESSION_KEY);
        $hold = $holdId ? Appointment::query()->whereKey($holdId)->where('status', AppointmentStatus::Held)->first() : null;

        $deleted = $hold && Appointment::query()->whereKey($hold->id)->where('status', AppointmentStatus::Held)->delete();
        if ($deleted && $hold->hold_expires_at->isFuture()) {
            $this->publish->handle($hold, 'free');
        }
    }
}
