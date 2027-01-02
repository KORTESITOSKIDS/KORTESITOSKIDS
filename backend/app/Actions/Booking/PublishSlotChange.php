<?php

namespace App\Actions\Booking;

use App\Events\Booking\SlotChanged;
use App\Models\Appointment;

class PublishSlotChange
{
    // The booking never depends on Reverb: if it is down or not set up, the error is logged and the screens catch up on their next load.
    public function handle(Appointment $appointment, string $state): void
    {
        rescue(fn () => event(new SlotChanged($appointment, $state)));
    }
}
