<?php

namespace Tests\Feature\Api\Booking;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingServicesTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    private const TUESDAY = [[2, '09:00', '12:00']];

    private const ENDPOINT = '/api/booking/services';

    public function test_only_active_services_an_active_worker_does_are_listed_without_signing_in(): void
    {
        $laura = $this->worker('Laura', self::TUESDAY);
        $andres = $this->worker('Andrés', self::TUESDAY, user: ['active' => false]);
        $this->offers($laura, $this->service(30), $this->service(60));
        $this->offers($andres, $this->service(90));
        $this->offers($laura, $hidden = $this->service(120));
        $hidden->forceFill(['active' => false])->save();

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.*.slug', ['servicio-30', 'servicio-60'])
            ->assertJsonPath('data.0.price', 35000)
            ->assertJsonPath('data.0.duration_min', 30)
            ->assertJsonPath('data.0.category_slug', null);
    }

    public function test_a_service_only_a_worker_without_shifts_does_is_not_listed(): void
    {
        $this->offers($this->worker('Laura', self::TUESDAY), $this->service(30));
        $this->offers($this->worker('Isabela'), $this->service(60));

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonPath('data.*.slug', ['servicio-30']);
    }

    public function test_a_service_two_workers_do_is_listed_once(): void
    {
        $this->offers($this->worker('Laura', self::TUESDAY), $this->service());
        $this->offers($this->worker('Valentina', self::TUESDAY), $this->service());

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_one_connection_gets_sixty_booking_requests_a_minute(): void
    {
        for ($request = 1; $request <= 60; $request++) {
            $this->getJson(self::ENDPOINT)->assertOk();
        }

        $this->getJson(self::ENDPOINT)->assertStatus(429)->assertJsonPath('code', 429);
    }
}
