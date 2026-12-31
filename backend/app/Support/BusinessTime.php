<?php

namespace App\Support;

use Carbon\CarbonImmutable;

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
