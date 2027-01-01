<?php

namespace App\Enums;

enum AppointmentAction: string
{
    case Confirmed = 'confirmed';
    case Moved = 'moved';
    case Cancelled = 'cancelled';
}
