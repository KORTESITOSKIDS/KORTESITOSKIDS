<?php

namespace Tests\Feature\Api\Booking;

use App\Models\Worker;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;

// Each browser has its own session cookie; Camila's is the first one.
trait HoldsSlots
{
    private const TUESDAY = '2027-01-05';

    private Worker $laura;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[2, '09:00', '12:00']]);
        $this->offers($this->laura, $this->service(30), $this->service(60));
        $this->fromFrontend()->withCredentials();
        $this->browser('camila');
    }

    private function browser(string $name): void
    {
        $this->app['session']->flush();
        $this->withCookie(config('session.cookie'), str_pad($name, 40, '0'));
    }

    private function hold(string $time, string $date = self::TUESDAY, int $duration = 30): TestResponse
    {
        return $this->postJson('/api/booking/hold', [
            'service' => "servicio-{$duration}",
            'worker' => $this->laura->id,
            'starts_at' => BusinessTime::toUtc($date, $time)->toJSON(),
        ]);
    }

    private function states(int $duration = 30): array
    {
        $slots = $this->getJson("/api/booking/slots?service=servicio-{$duration}&worker={$this->laura->id}&date=".self::TUESDAY)->json('data.slots');

        return collect($slots)->mapWithKeys(fn (array $slot) => [
            CarbonImmutable::parse($slot['starts_at'])->setTimezone(config('app.business_timezone'))->format('H:i') => $slot['state'],
        ])->all();
    }
}
