<?php

namespace Tests\Feature\Actions\Booking;

use App\Actions\Booking\ListBookingDays;
use App\Enums\AppointmentStatus;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListBookingDaysTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    public function test_on_monday_morning_the_whole_week_shows_with_the_reason_of_each_day_without_times(): void
    {
        $this->at('2027-01-04', '07:00');
        $laura = $this->worker('Laura', [[1, '09:00', '12:00'], [2, '09:00', '12:00'], [3, '09:00', '12:00'], [5, '09:00', '12:00'], [7, '09:00', '12:00']]);
        $this->specialDate('2027-01-06', null, null, 'Inventario');
        $this->hours(6, null, null);

        $this->assertSame([
            ['date' => '2027-01-04', 'reason' => null, 'special_reason' => null],
            ['date' => '2027-01-05', 'reason' => null, 'special_reason' => null],
            ['date' => '2027-01-06', 'reason' => 'closed', 'special_reason' => 'Inventario'],
            ['date' => '2027-01-07', 'reason' => 'day_off', 'special_reason' => null],
            ['date' => '2027-01-08', 'reason' => null, 'special_reason' => null],
            ['date' => '2027-01-09', 'reason' => 'closed', 'special_reason' => null],
            ['date' => '2027-01-10', 'reason' => null, 'special_reason' => null],
        ], $this->days($laura));
    }

    public function test_on_saturday_evening_only_sunday_is_left(): void
    {
        $this->at('2027-01-09', '18:00');
        $laura = $this->worker('Laura', [[6, '09:00', '19:00'], [7, '09:00', '17:00']]);

        $this->assertSame(['2027-01-10'], array_column($this->days($laura), 'date'));
    }

    public function test_today_stays_while_it_has_times_even_if_they_are_all_booked(): void
    {
        $this->at('2027-01-04', '07:00');
        $laura = $this->worker('Laura', [[1, '09:00', '10:00']]);
        $this->appointment($laura, AppointmentStatus::Confirmed, '2027-01-04', '09:00', '10:00');

        $this->assertSame(['date' => '2027-01-04', 'reason' => null, 'special_reason' => null], $this->days($laura, duration: 60)[0]);
    }

    public function test_on_sunday_evening_no_day_is_left_until_monday_at_midnight(): void
    {
        $laura = $this->worker('Laura', [[1, '09:00', '12:00'], [7, '09:00', '17:00']]);

        $this->at('2027-01-10', '23:59');
        $this->assertSame([], $this->days($laura));

        $this->at('2027-01-11', '00:00');
        $days = array_column($this->days($laura), 'date');
        $this->assertSame(['2027-01-11', '2027-01-17'], [$days[0], end($days)]);
        $this->assertCount(7, $days);
    }

    public function test_more_booking_weeks_list_the_next_week_too(): void
    {
        config(['booking.weeks' => 2]);
        $this->at('2027-01-04', '07:00');

        $days = array_column($this->days($this->worker('Laura', [[1, '09:00', '12:00']])), 'date');

        $this->assertCount(14, $days);
        $this->assertSame('2027-01-17', end($days));
    }

    private function days(Worker $worker, int $duration = 30): array
    {
        return app(ListBookingDays::class)->handle($worker, $this->service($duration));
    }
}
