<?php

namespace App\Actions\WhatsApp;

use Illuminate\Support\Str;

class BusinessHours
{
    private const WEEKDAYS = [
        'lunes' => 1,
        'martes' => 2,
        'miercoles' => 3,
        'jueves' => 4,
        'viernes' => 5,
        'sabado' => 6,
        'domingo' => 7,
    ];

    public static function today(string $hours): array
    {
        $today = now(config('app.business_timezone'))->locale('es');
        $hours = trim($hours);
        $matches = [];
        $specialHours = [];
        $recognized = true;

        foreach (preg_split('/\R/', $hours, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$label, $schedule] = array_pad(explode(':', $line, 2), 2, '');
            $label = Str::ascii(mb_strtolower(trim($label)));
            $schedule = trim($schedule);
            if (in_array($label, ['festivos', 'dias festivos'], true) && $schedule !== '') {
                $specialHours[] = trim($line);

                continue;
            }

            $days = self::days($label);
            if ($days === [] || $schedule === '') {
                $recognized = false;
            } elseif (in_array($today->isoWeekday(), $days, true)) {
                $matches[] = $schedule;
            }
        }

        return [
            'today' => $today->dayName,
            'today_hours' => $recognized && count($matches) === 1 ? $matches[0] : null,
            'hours' => $hours,
            'special_hours' => implode("\n", $specialHours),
        ];
    }

    private static function days(string $label): array
    {
        if (preg_match('/\A(\w+)(?:\s+a\s+|\s*-\s*)(\w+)\z/', $label, $range)) {
            $first = self::weekday($range[1]);
            $last = self::weekday($range[2]);

            return $first !== null && $last !== null && $first <= $last ? range($first, $last) : [];
        }

        $days = [];
        foreach (preg_split('/\s*(?:,|\by\b)\s*/', $label) as $day) {
            $weekday = self::weekday($day);
            if ($weekday === null) {
                return [];
            }

            $days[] = $weekday;
        }

        return $days;
    }

    private static function weekday(string $day): ?int
    {
        return self::WEEKDAYS[$day] ?? self::WEEKDAYS[rtrim($day, 's')] ?? null;
    }
}
