<?php

namespace Tests\Feature\Api\Booking;

use App\Actions\Booking\HoldSlot;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingHoldTest extends TestCase
{
    use BuildsBookingWeek;
    use HoldsSlots;
    use RefreshDatabase;

    private const BOOKED = 'Esta hora ya fue reservada. Elige otra.';

    private const HELD = 'Otra persona está reservando esta hora. Elige otra.';

    private const NOT_OFFERED = 'Ese horario ya no se puede reservar.';

    public function test_a_client_holds_a_time_for_ten_minutes_in_their_session(): void
    {
        $this->hold('10:00')
            ->assertCreated()
            ->assertJsonPath('message', 'Te apartamos este horario por 10 minutos.')
            ->assertJsonPath('data', [
                'starts_at' => '2027-01-05T15:00:00.000000Z',
                'ends_at' => '2027-01-05T15:30:00.000000Z',
                'hold_expires_at' => now()->addMinutes(10)->toJSON(),
            ]);

        $hold = Appointment::query()->sole();
        $this->assertSame(AppointmentStatus::Held, $hold->status);
        $this->assertSame([30, null, null], [$hold->duration_min, $hold->price, $hold->client_name]);
        $this->assertSame($hold->id, session(HoldSlot::SESSION_KEY));
    }

    public function test_other_people_see_the_hold_in_progress_while_the_client_sees_it_free(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->assertSame('free', $this->states()['10:00']);

        $this->browser('otra-mama');
        $this->assertSame('held', $this->states()['10:00']);
    }

    public function test_holding_another_time_releases_the_previous_one(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->hold('11:00')->assertCreated();

        $hold = Appointment::query()->sole();
        $this->assertSame('2027-01-05 16:00:00', $hold->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame($hold->id, session(HoldSlot::SESSION_KEY));
    }

    public function test_the_client_can_move_the_hold_to_a_time_next_to_it(): void
    {
        $this->hold('10:00', duration: 60)->assertCreated();

        $this->assertSame(['09:00' => 'free', '09:30' => 'free', '10:00' => 'free', '10:30' => 'free', '11:00' => 'free'], $this->states(60));
        $this->hold('10:30', duration: 60)->assertCreated();
        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_a_time_someone_else_is_holding_says_another_person_is_booking_it(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: 5);

        $this->hold('10:00')->assertStatus(409)->assertJsonPath('message', self::HELD);
        $this->assertNull(session(HoldSlot::SESSION_KEY));
    }

    public function test_a_booked_time_says_it_was_already_booked_even_next_to_a_hold(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: 5);
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:30', '11:00');

        $this->hold('10:30')->assertStatus(409)->assertJsonPath('message', self::BOOKED);
        $this->hold('10:00', duration: 60)->assertStatus(409)->assertJsonPath('message', self::BOOKED);
        $this->assertNull(session(HoldSlot::SESSION_KEY));
    }

    public function test_a_hold_that_fails_keeps_the_previous_one(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '11:00', '11:30');
        $previous = $this->hold('10:00')->assertCreated();

        $this->hold('11:00')->assertStatus(409);

        $hold = Appointment::query()->where('status', AppointmentStatus::Held)->sole();
        $this->assertSame($previous->json('data.starts_at'), $hold->starts_at->toJSON());
        $this->assertSame($hold->id, session(HoldSlot::SESSION_KEY));
    }

    public function test_an_expired_hold_of_someone_else_is_cleared_and_its_time_can_be_held(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: -1);

        $this->hold('10:00')->assertCreated();

        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_a_time_the_booking_does_not_offer_cannot_be_held(): void
    {
        foreach ([['09:15', self::TUESDAY], ['13:00', self::TUESDAY], ['10:00', '2027-01-12']] as [$time, $date]) {
            $this->hold($time, $date)->assertStatus(422)->assertJsonPath('message', self::NOT_OFFERED);
        }

        $this->at(self::TUESDAY, '09:00');
        $this->hold('10:30')->assertStatus(422)->assertJsonPath('message', self::NOT_OFFERED);
        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_a_time_in_another_format_is_rejected(): void
    {
        $this->postJson('/api/booking/hold', ['service' => 'servicio-30', 'worker' => $this->laura->id, 'starts_at' => '2027-01-05 15:00'])
            ->assertStatus(422)
            ->assertJsonPath('message', self::NOT_OFFERED)
            ->assertJsonValidationErrors(['starts_at']);
    }

    public function test_a_service_or_a_worker_that_is_gone_sends_the_client_back(): void
    {
        $this->laura->services()->detach($this->service(60)->id);
        $this->hold('10:00', duration: 60)->assertStatus(422)->assertJsonValidationErrors(['worker']);

        $this->service(30)->forceFill(['active' => false])->save();
        $this->hold('10:00')->assertStatus(422)->assertJsonValidationErrors(['service']);
    }

    public function test_a_call_from_outside_the_app_has_no_session_to_keep_the_hold(): void
    {
        $this->withHeader('Origin', 'https://otro-sitio.com');

        $this->hold('10:00')->assertStatus(419)->assertJsonPath('message', 'Tu sesión expiró. Intenta de nuevo.');
        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_one_session_gets_ten_holds_a_minute(): void
    {
        foreach (range(1, 10) as $try) {
            $this->hold($try % 2 ? '10:00' : '10:30')->assertCreated();
        }

        $this->hold('11:00')->assertStatus(429);
    }

    public function test_one_ip_gets_thirty_holds_a_minute_even_clearing_cookies(): void
    {
        foreach (['uno' => ['09:00', '09:30'], 'dos' => ['10:00', '10:30'], 'tres' => ['11:00', '11:30']] as $browser => $times) {
            $this->browser($browser);
            foreach (range(1, 10) as $try) {
                $this->hold($times[$try % 2])->assertCreated();
            }
        }

        $this->browser('cuatro');
        $this->hold('11:00')->assertStatus(429);
    }
}
