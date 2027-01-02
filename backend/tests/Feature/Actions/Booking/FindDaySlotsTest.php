<?php

namespace Tests\Feature\Actions\Booking;

use App\Actions\Booking\FindDaySlots;
use App\Enums\AppointmentStatus;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FindDaySlotsTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    private const TUESDAY = '2027-01-05';

    private Worker $laura;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[2, '09:00', '12:00']]);
    }

    public function test_a_shift_offers_every_half_hour_the_service_fits(): void
    {
        $day = $this->slots();

        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00', '11:30'], array_keys($this->states($day)));
        $this->assertSame(['free'], array_values(array_unique($this->states($day))));
        $this->assertNull($day['reason']);
        $this->assertSame('2027-01-05 14:00:00', $day['slots'][0]['starts_at']->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-05 14:30:00', $day['slots'][0]['ends_at']->utc()->format('Y-m-d H:i:s'));
    }

    public function test_a_longer_service_must_end_inside_the_shift(): void
    {
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '11:00'], array_keys($this->states($this->slots(duration: 60))));
    }

    public function test_the_business_hours_trim_the_shift(): void
    {
        $this->hours(2, '10:00', '11:30');

        $this->assertSame(['10:00', '10:30', '11:00'], array_keys($this->states($this->slots())));
    }

    public function test_a_closed_special_date_says_its_reason(): void
    {
        $this->specialDate(self::TUESDAY, null, null, 'Inventario');

        $day = $this->slots();

        $this->assertSame(['closed', 'Inventario', []], [$day['reason'], $day['special_reason'], $day['slots']]);
    }

    public function test_a_weekday_the_business_does_not_open_is_closed(): void
    {
        $this->hours(2, null, null);

        $day = $this->slots();

        $this->assertSame(['closed', null, []], [$day['reason'], $day['special_reason'], $day['slots']]);
    }

    public function test_a_special_date_with_short_hours_only_offers_those(): void
    {
        $this->specialDate(self::TUESDAY, '10:00', '11:00', 'Medio día');

        $this->assertSame(['10:00', '10:30'], array_keys($this->states($this->slots())));
    }

    public function test_a_weekday_without_shifts_is_a_day_off(): void
    {
        $day = $this->slots(date: '2027-01-06');

        $this->assertSame(['day_off', []], [$day['reason'], $day['slots']]);
    }

    public function test_the_first_time_starts_two_hours_after_now(): void
    {
        $this->laura->shifts()->update(['ends_at' => '14:00']);
        $this->at(self::TUESDAY, '09:50');

        $this->assertSame(['12:00', '12:30', '13:00', '13:30'], array_keys($this->states($this->slots())));
    }

    public function test_without_notice_the_times_start_from_now_but_never_in_the_past(): void
    {
        $this->at(self::TUESDAY, '09:50');
        $day = app(FindDaySlots::class)->handle($this->laura, $this->service(), self::TUESDAY, withNotice: false);

        $this->assertSame(['10:00', '10:30', '11:00', '11:30'], array_keys($this->states($day)));
    }

    public function test_a_day_whose_times_already_passed_has_none(): void
    {
        $this->at(self::TUESDAY, '10:00');

        $day = $this->slots();

        $this->assertSame(['none', []], [$day['reason'], $day['slots']]);
    }

    public function test_a_live_hold_shows_as_held_until_its_last_hold_expires(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: 5);
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:30', '11:00', holdMinutes: 9);

        $slots = collect($this->slots(duration: 60)['slots'])->keyBy(fn (array $slot) => $this->time($slot));

        $this->assertSame(['09:00' => 'free', '09:30' => 'held', '10:00' => 'held', '10:30' => 'held', '11:00' => 'free'], $slots->map->state->all());
        $this->assertEquals(now()->addMinutes(5), $slots['09:30']['hold_expires_at']);
        $this->assertEquals(now()->addMinutes(9), $slots['10:00']['hold_expires_at']);
        $this->assertNull($slots['09:00']['hold_expires_at']);
    }

    public function test_an_expired_hold_and_a_cancelled_appointment_free_their_time(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: -1);
        $this->appointment($this->laura, AppointmentStatus::Cancelled, self::TUESDAY, '10:30', '11:00');

        $this->assertSame(['free'], array_values(array_unique($this->states($this->slots()))));
    }

    public function test_a_confirmed_appointment_books_every_time_it_overlaps(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '11:00');

        $this->assertSame(
            ['09:00' => 'free', '09:30' => 'booked', '10:00' => 'booked', '10:30' => 'booked', '11:00' => 'free'],
            $this->states($this->slots(duration: 60)),
        );
    }

    public function test_a_time_over_a_booked_and_a_held_appointment_shows_as_booked(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '10:30');
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:30', '11:00', holdMinutes: 5);

        $states = $this->states($this->slots(duration: 60));

        $this->assertSame(['booked', 'booked', 'held'], [$states['09:30'], $states['10:00'], $states['10:30']]);
    }

    public function test_an_ignored_appointment_keeps_its_time_free(): void
    {
        $own = $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '11:00', holdMinutes: 5);

        $day = app(FindDaySlots::class)->handle($this->laura, $this->service(60), self::TUESDAY, ignoring: $own->id);

        $this->assertSame(['free'], array_values(array_unique($this->states($day))));
    }

    public function test_another_workers_appointments_do_not_take_lauras_times(): void
    {
        $valentina = $this->worker('Valentina', [[2, '09:00', '12:00']]);
        $this->appointment($valentina, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '11:00');

        $this->assertSame(['free'], array_values(array_unique($this->states($this->slots()))));
    }

    public function test_only_the_current_week_can_be_booked(): void
    {
        $this->laura->shifts()->createMany([
            ['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '12:00'],
            ['weekday' => 7, 'starts_at' => '09:00', 'ends_at' => '12:00'],
        ]);
        $this->at(self::TUESDAY, '07:00');

        $sunday = $this->slots(date: '2027-01-10');
        $nextMonday = $this->slots(date: '2027-01-11');
        $lastMonday = $this->slots(date: '2027-01-04');

        $this->assertCount(6, $sunday['slots']);
        $this->assertSame(['none', []], [$nextMonday['reason'], $nextMonday['slots']]);
        $this->assertSame(['none', []], [$lastMonday['reason'], $lastMonday['slots']]);
    }

    public function test_more_booking_weeks_open_the_next_monday(): void
    {
        config(['booking.weeks' => 2]);
        $this->laura->shifts()->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '12:00']);

        $this->assertCount(6, $this->slots(date: '2027-01-11')['slots']);
        $this->assertSame([], $this->slots(date: '2027-01-18')['slots']);
    }

    private function slots(string $date = self::TUESDAY, int $duration = 30): array
    {
        return app(FindDaySlots::class)->handle($this->laura, $this->service($duration), $date);
    }

    // Each start time on the business's clock with its state: ['09:00' => 'free', ...].
    private function states(array $day): array
    {
        return collect($day['slots'])->mapWithKeys(fn (array $slot) => [$this->time($slot) => $slot['state']])->all();
    }

    private function time(array $slot): string
    {
        return $slot['starts_at']->setTimezone(config('app.business_timezone'))->format('H:i');
    }
}
