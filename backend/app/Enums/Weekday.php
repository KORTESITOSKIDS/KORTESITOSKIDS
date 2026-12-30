<?php

namespace App\Enums;

// Days of the week as the panel stores them: 1 = lunes, 7 = domingo.
enum Weekday: int
{
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;
    case Saturday = 6;
    case Sunday = 7;

    public function label(): string
    {
        return match ($this) {
            self::Monday => 'lunes',
            self::Tuesday => 'martes',
            self::Wednesday => 'miércoles',
            self::Thursday => 'jueves',
            self::Friday => 'viernes',
            self::Saturday => 'sábado',
            self::Sunday => 'domingo',
        };
    }
}
