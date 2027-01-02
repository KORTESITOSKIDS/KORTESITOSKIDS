<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

// The business's clock: the only reader of its time zone (rules.md 1.7).
class BusinessTime
{
    // Today at midnight, on the business's clock.
    public static function today(): CarbonImmutable
    {
        return self::current()->startOfDay();
    }

    public static function endOfToday(): CarbonImmutable
    {
        return self::current()->endOfDay();
    }

    // Sunday at 23:59:59 of the current week, or of the week $weeks - 1 after it; weeks run Monday to Sunday.
    public static function endOfWeek(int $weeks = 1): CarbonImmutable
    {
        return self::current()->endOfWeek(CarbonInterface::SUNDAY)->addWeeks($weeks - 1);
    }

    // The calendar day of a moment on the business's clock: 2027-01-06 02:00 UTC -> "2027-01-05".
    public static function dateOf(CarbonInterface $moment): string
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::zone())->toDateString();
    }

    // A date and time on the business's clock as the exact moment in UTC: ('2026-12-28', '15:00') -> 20:00 UTC.
    // A day may arrive as "2026-12-28 00:00:00"; only its date counts.
    public static function toUtc(string $date, string $time = '00:00'): CarbonImmutable
    {
        return CarbonImmutable::parse(substr($date, 0, 10)." {$time}", self::zone())->utc();
    }

    private static function current(): CarbonImmutable
    {
        return now(self::zone())->toImmutable();
    }

    private static function zone(): string
    {
        return config('app.business_timezone');
    }
}
