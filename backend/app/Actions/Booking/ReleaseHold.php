<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Contracts\Session\Session;

class ReleaseHold
{
    // Drops the session's hold, if any; a hold that already became an appointment stays.
    public function handle(Session $session): void
    {
        if ($holdId = $session->pull(HoldSlot::SESSION_KEY)) {
            Appointment::query()->whereKey($holdId)->where('status', AppointmentStatus::Held)->delete();
        }
    }
}
