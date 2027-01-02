<?php

namespace Tests\Feature\Api\Booking;

use App\Actions\Booking\HoldSlot;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingReleaseTest extends TestCase
{
    use BuildsBookingWeek;
    use HoldsSlots;
    use RefreshDatabase;

    public function test_the_client_releases_their_hold_and_the_time_is_free_for_everyone(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->deleteJson('/api/booking/hold')->assertOk()->assertJsonPath('message', 'Soltamos el horario.');

        $this->assertSame(0, Appointment::query()->count());
        $this->assertNull(session(HoldSlot::SESSION_KEY));
        $this->browser('otra-mama');
        $this->assertSame('free', $this->states()['10:00']);
    }

    public function test_releasing_without_a_hold_answers_ok(): void
    {
        $this->deleteJson('/api/booking/hold')->assertOk();
    }

    public function test_a_session_cannot_release_someone_elses_hold(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->browser('otra-mama');
        $this->deleteJson('/api/booking/hold')->assertOk();

        $this->assertSame(1, Appointment::query()->where('status', AppointmentStatus::Held)->count());
    }

    public function test_an_appointment_already_confirmed_is_never_released(): void
    {
        $appointment = $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '10:30');
        session([HoldSlot::SESSION_KEY => $appointment->id]);

        $this->deleteJson('/api/booking/hold')->assertOk();

        $this->assertModelExists($appointment);
    }

    public function test_a_call_from_outside_the_app_has_no_hold_to_release(): void
    {
        $this->withHeader('Origin', 'https://otro-sitio.com');

        $this->deleteJson('/api/booking/hold')->assertStatus(419);
    }
}
