<?php

namespace App\Actions\WhatsApp;

use App\Enums\Weekday;
use App\Models\Business;
use App\Models\BusinessHour;
use App\Models\BusinessSpecialDate;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;

class BusinessHours
{
    public static function week(Business $business): array
    {
        $business->loadSchedule(upcomingOnly: true);

        return [
            'hours' => $business->hours->map(fn (BusinessHour $hour): array => [
                'day' => ucfirst(Weekday::from($hour->weekday)->label()),
                'period' => self::period($hour->opensAt(), $hour->closesAt()),
            ])->all(),
            'special_dates' => $business->specialDates->map(fn (BusinessSpecialDate $date): array => [
                'date' => CarbonImmutable::createFromFormat('!Y-m-d', substr($date->date, 0, 10))
                    ->locale('es')->translatedFormat('l j \\d\\e F'),
                'reason' => $date->reason,
                'period' => self::period($date->opens_at, $date->closes_at),
            ])->all(),
        ];
    }

    public static function today(Business $business): array
    {
        $today = BusinessTime::today();
        $weekday = Weekday::from($today->isoWeekday());
        $specialDate = $business->specialDates()->where('date', $today->toDateString())->first();
        $schedule = $specialDate ?? $business->hours()->where('weekday', $weekday->value)->first();

        if ($schedule === null) {
            return [];
        }

        return [
            'day' => $weekday->label(),
            'period' => self::period($schedule->opens_at, $schedule->closes_at),
            'reason' => $specialDate?->reason,
        ];
    }

    private static function period(?string $opensAt, ?string $closesAt): ?string
    {
        if ($opensAt === null || $closesAt === null) {
            return null;
        }

        return self::time($opensAt).' a '.self::time($closesAt);
    }

    private static function time(string $time): string
    {
        $formatted = CarbonImmutable::createFromFormat('!H:i', substr($time, 0, 5))->format('g:i a');

        return strtr($formatted, ['am' => 'a. m.', 'pm' => 'p. m.']);
    }
}
