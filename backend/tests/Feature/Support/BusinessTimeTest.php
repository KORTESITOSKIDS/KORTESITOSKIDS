<?php

namespace Tests\Feature\Support;

use App\Support\BusinessTime;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BusinessTimeTest extends TestCase
{
    public function test_at_11_30_pm_in_bogota_it_is_still_today_although_utc_is_already_tomorrow(): void
    {
        $this->travelTo(Carbon::parse('2026-12-27 04:30', 'UTC'));

        $this->assertSame('2026-12-26 00:00:00 -05:00', BusinessTime::today()->format('Y-m-d H:i:s P'));
        $this->assertSame('2026-12-26 23:59:59 -05:00', BusinessTime::endOfToday()->format('Y-m-d H:i:s P'));
    }

    public function test_a_new_day_starts_at_midnight_in_bogota(): void
    {
        // 5:01 am UTC is 12:01 am in Bogotá.
        $this->travelTo(Carbon::parse('2026-12-27 05:01', 'UTC'));

        $this->assertSame('2026-12-27', BusinessTime::today()->toDateString());
    }

    public function test_a_date_and_time_of_the_business_becomes_the_exact_moment_in_utc(): void
    {
        $this->assertSame('2026-12-28T20:00:00+00:00', BusinessTime::toUtc('2026-12-28', '15:00')->toIso8601String());
        $this->assertSame('2026-12-26T05:00:00+00:00', BusinessTime::toUtc('2026-12-26')->toIso8601String());
        // The latest closing, 10:00 pm, is already the next day in UTC.
        $this->assertSame('2026-12-27T03:00:00+00:00', BusinessTime::toUtc('2026-12-26', '22:00')->toIso8601String());
    }

    public function test_a_special_date_that_arrives_with_a_time_and_an_hour_with_seconds_still_converts(): void
    {
        $this->assertSame('2026-12-24T14:00:00+00:00', BusinessTime::toUtc('2026-12-24 00:00:00', '09:00:00')->toIso8601String());
    }
}
