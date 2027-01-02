<?php

namespace Tests\Feature\Api\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingSlotsTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    private Worker $laura;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[2, '09:00', '10:00']]);
        $this->offers($this->laura, $this->service());
    }

    public function test_the_times_of_a_day_come_in_utc_with_their_state(): void
    {
        $this->getJson($this->endpoint('2027-01-05'))
            ->assertOk()
            ->assertJsonPath('data.date', '2027-01-05')
            ->assertJsonPath('data.reason', null)
            ->assertJsonPath('data.slots', [
                ['starts_at' => '2027-01-05T14:00:00.000000Z', 'ends_at' => '2027-01-05T14:30:00.000000Z', 'state' => 'free', 'hold_expires_at' => null],
                ['starts_at' => '2027-01-05T14:30:00.000000Z', 'ends_at' => '2027-01-05T15:00:00.000000Z', 'state' => 'free', 'hold_expires_at' => null],
            ]);
    }

    public function test_a_held_time_shows_when_it_frees_up_but_not_who_holds_it(): void
    {
        $hold = $this->appointment($this->laura, AppointmentStatus::Held, '2027-01-05', '09:00', '09:30', holdMinutes: 8);
        $hold->forceFill(['client_name' => 'Camila', 'client_phone' => '3001234567', 'client_email' => 'camila@correo.com'])->save();

        $response = $this->getJson($this->endpoint('2027-01-05'))
            ->assertOk()
            ->assertJsonPath('data.slots.0.state', 'held')
            ->assertJsonPath('data.slots.0.hold_expires_at', now()->addMinutes(8)->toJSON());

        $this->assertStringNotContainsString('Camila', $response->getContent());
        $this->assertStringNotContainsString('3001234567', $response->getContent());
    }

    public function test_a_closed_day_comes_with_its_reason(): void
    {
        $this->specialDate('2027-01-05', null, null, 'Inventario');

        $this->getJson($this->endpoint('2027-01-05'))
            ->assertOk()
            ->assertJsonPath('data', ['date' => '2027-01-05', 'reason' => 'closed', 'special_reason' => 'Inventario', 'slots' => []]);
    }

    public function test_a_day_outside_this_week_cannot_be_booked(): void
    {
        foreach (['2027-01-11', '2027-01-03', '05-01-2027', '2027-02-30', ''] as $date) {
            $this->getJson($this->endpoint($date))
                ->assertStatus(422)
                ->assertJsonPath('message', 'Ese día no se puede reservar.')
                ->assertJsonValidationErrors(['date']);
        }
    }

    public function test_the_worker_is_checked_before_the_day(): void
    {
        $this->laura->services()->detach();

        $this->getJson($this->endpoint('2027-01-11'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Este peluquero ya no hace este servicio. Elige otro.');
    }

    private function endpoint(string $date): string
    {
        return "/api/booking/slots?service=servicio-30&worker={$this->laura->id}&date={$date}";
    }
}
