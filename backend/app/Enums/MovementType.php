<?php

namespace App\Enums;

enum MovementType: string
{
    case Entry = 'entry';
    case Sale = 'sale';
    case InternalUse = 'internal_use';
    case Adjustment = 'adjustment';
}
