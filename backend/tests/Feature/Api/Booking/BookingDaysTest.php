<?php

namespace Tests\Feature\Api\Booking;

use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingDaysTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    private Worker $laura;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[1, '09:00', '12:00'], [2, '09:00', '12:00']]);
        $this->offers($this->laura, $this->service());
    }

    public function test_on_monday_morning_the_client_gets_the_week_with_the_reason_of_each_day(): void
    {
        $this->specialDate('2027-01-06', null, null, 'Inventario');

        $this->getJson($this->endpoint())
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0', ['date' => '2027-01-04', 'reason' => null, 'special_reason' => null])
            ->assertJsonPath('data.2', ['date' => '2027-01-06', 'reason' => 'closed', 'special_reason' => 'Inventario'])
            ->assertJsonPath('data.3', ['date' => '2027-01-07', 'reason' => 'day_off', 'special_reason' => null]);
    }

    public function test_a_worker_who_stopped_doing_the_service_sends_the_client_back(): void
    {
        $this->laura->services()->detach();

        $this->assertWorkerGone($this->endpoint());
    }

    public function test_an_inactive_worker_or_a_wrong_id_sends_the_client_back(): void
    {
        $this->laura->user->forceFill(['active' => false])->save();

        $this->assertWorkerGone($this->endpoint());
        $this->assertWorkerGone('/api/booking/days?service=servicio-30&worker=laura');
        $this->assertWorkerGone('/api/booking/days?service=servicio-30');
    }

    public function test_an_inactive_service_is_reported_before_the_worker(): void
    {
        $this->service()->forceFill(['active' => false])->save();

        $this->getJson($this->endpoint())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Este servicio ya no está disponible. Elige otro.')
            ->assertJsonValidationErrors(['service'])
            ->assertJsonMissingValidationErrors(['worker']);
    }

    private function endpoint(): string
    {
        return "/api/booking/days?service=servicio-30&worker={$this->laura->id}";
    }

    private function assertWorkerGone(string $endpoint): void
    {
        $this->getJson($endpoint)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Este peluquero ya no hace este servicio. Elige otro.')
            ->assertJsonValidationErrors(['worker']);
    }
}
