<?php

namespace Tests\Feature\Api\Booking;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingWorkersTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    private const TUESDAY = [[2, '09:00', '12:00']];

    private const ENDPOINT = '/api/booking/workers?service=servicio-30';

    public function test_only_active_workers_who_do_the_service_are_listed_by_name(): void
    {
        $this->offers($valentina = $this->worker('Valentina', self::TUESDAY), $this->service());
        $this->offers($laura = $this->worker('Laura', self::TUESDAY), $this->service());
        $this->offers($this->worker('Andrés', self::TUESDAY, user: ['active' => false]), $this->service());
        $this->offers($this->worker('Sofía', self::TUESDAY, user: ['active' => false, 'password' => null]), $this->service());
        $this->offers($this->worker('Marcela', self::TUESDAY), $this->service(60));

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.*.id', [$laura->id, $valentina->id])
            ->assertJsonPath('data.*.name', ['Laura', 'Valentina'])
            ->assertJsonPath('data.0.worker_type.name', 'Peluquero');
    }

    public function test_a_worker_without_shifts_is_not_listed_until_an_admin_sets_their_week(): void
    {
        $this->offers($this->worker('Laura', self::TUESDAY), $this->service());
        $this->offers($isabela = $this->worker('Isabela'), $this->service());

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonPath('data.*.name', ['Laura']);

        $isabela->shifts()->create(['weekday' => 3, 'starts_at' => '09:00', 'ends_at' => '12:00']);

        $this->getJson(self::ENDPOINT)->assertOk()->assertJsonPath('data.*.name', ['Isabela', 'Laura']);
    }

    public function test_a_worker_shows_only_a_name_a_photo_and_a_position(): void
    {
        $this->offers($this->worker('Laura', self::TUESDAY), $this->service());

        $worker = $this->getJson(self::ENDPOINT)->assertOk()->json('data.0');

        $this->assertSame(['id', 'name', 'avatar', 'worker_type'], array_keys($worker));
        $this->assertSame(['name'], array_keys($worker['worker_type']));
    }

    public function test_only_a_photo_the_salon_uploaded_is_shown(): void
    {
        Storage::fake('s3');
        $this->offers($this->worker('Laura', self::TUESDAY, user: ['avatar' => 'team/laura.webp']), $this->service());
        $this->offers($this->worker('Valentina', self::TUESDAY, user: ['avatar' => 'https://lh3.googleusercontent.com/a/valentina']), $this->service());

        $response = $this->getJson(self::ENDPOINT)->assertOk();

        $this->assertStringEndsWith('team/laura.webp', $response->json('data.0.avatar'));
        $this->assertNull($response->json('data.1.avatar'));
    }

    public function test_a_service_that_is_gone_or_inactive_sends_the_client_back(): void
    {
        $this->offers($this->worker('Laura', self::TUESDAY), $service = $this->service());
        $service->forceFill(['active' => false])->save();

        foreach ([self::ENDPOINT, '/api/booking/workers?service=no-existe', '/api/booking/workers'] as $endpoint) {
            $this->getJson($endpoint)
                ->assertStatus(422)
                ->assertJsonPath('message', 'Este servicio ya no está disponible. Elige otro.')
                ->assertJsonValidationErrors(['service']);
        }
    }
}
