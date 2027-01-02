<?php

namespace Tests\Feature\Api\Booking;

use App\Enums\AppointmentStatus;
use App\Events\Booking\SlotChanged;
use App\Models\Appointment;
use App\Models\Country;
use App\Support\BusinessTime;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingSlotChangesTest extends TestCase
{
    use BuildsBookingWeek;
    use HoldsSlots;
    use RefreshDatabase;

    public function test_a_hold_is_published_on_its_day_with_the_worker_the_time_and_when_it_expires(): void
    {
        Event::fake([SlotChanged::class]);

        $this->hold('10:00')->assertCreated();

        $this->assertSame([
            ['booking.2027-01-05', 'slot.changed', $this->change('10:00', '10:30', 'held', now()->addMinutes(10)->toJSON())],
        ], $this->published());
    }

    public function test_an_evening_hold_goes_to_the_channel_of_its_day_in_bogota(): void
    {
        Event::fake([SlotChanged::class]);
        $this->hours(2, '09:00', '22:00');
        $this->laura->shifts()->create(['weekday' => 2, 'starts_at' => '19:00', 'ends_at' => '21:00']);

        $this->hold('20:00')->assertCreated();

        $this->assertSame('2027-01-06T01:00:00.000000Z', $this->published()[0][2]['starts_at']);
        $this->assertSame('booking.2027-01-05', $this->published()[0][0]);
    }

    public function test_changing_to_another_day_frees_the_old_time_on_its_own_day(): void
    {
        Event::fake([SlotChanged::class]);
        $this->laura->shifts()->create(['weekday' => 3, 'starts_at' => '09:00', 'ends_at' => '12:00']);

        $this->hold('10:00')->assertCreated();
        $this->hold('11:00', '2027-01-06')->assertCreated();

        $expiry = now()->addMinutes(10)->toJSON();
        $this->assertSame([
            ['booking.2027-01-05', 'slot.changed', $this->change('10:00', '10:30', 'held', $expiry)],
            ['booking.2027-01-05', 'slot.changed', $this->change('10:00', '10:30', 'free')],
            ['booking.2027-01-06', 'slot.changed', $this->change('11:00', '11:30', 'held', $expiry, '2027-01-06')],
        ], $this->published());
    }

    public function test_a_time_that_cannot_be_held_publishes_nothing_and_keeps_the_previous_hold(): void
    {
        Event::fake([SlotChanged::class]);
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '11:00', '11:30');

        $this->hold('10:00')->assertCreated();
        $this->hold('11:00')->assertStatus(409);
        $this->hold('08:00')->assertStatus(422);

        $this->assertSame(['held'], array_column(array_column($this->published(), 2), 'state'));
        $this->assertSame(1, Appointment::query()->where('status', AppointmentStatus::Held)->count());
    }

    public function test_releasing_a_live_hold_publishes_it_free(): void
    {
        Event::fake([SlotChanged::class]);

        $this->hold('10:00')->assertCreated();
        $this->deleteJson('/api/booking/hold')->assertOk();

        $this->assertSame(['booking.2027-01-05', 'slot.changed', $this->change('10:00', '10:30', 'free')], $this->published()[1]);
    }

    public function test_releasing_nothing_or_an_expired_hold_publishes_nothing(): void
    {
        Event::fake([SlotChanged::class]);

        $this->deleteJson('/api/booking/hold')->assertOk();
        $this->hold('10:00')->assertCreated();
        $this->travel(11)->minutes();
        $this->deleteJson('/api/booking/hold')->assertOk();

        $this->assertSame(['held'], array_column(array_column($this->published(), 2), 'state'));
    }

    public function test_an_expired_hold_is_not_freed_again_when_holding_another_time(): void
    {
        Event::fake([SlotChanged::class]);

        $this->hold('10:00')->assertCreated();
        $this->travel(11)->minutes();
        $this->hold('11:00')->assertCreated();

        $this->assertSame(['held', 'held'], array_column(array_column($this->published(), 2), 'state'));
    }

    public function test_a_confirmation_is_published_booked_without_the_client_data(): void
    {
        Event::fake([SlotChanged::class]);

        $this->hold('10:00')->assertCreated();
        $this->confirm()->assertCreated();

        $this->assertSame(['booking.2027-01-05', 'slot.changed', $this->change('10:00', '10:30', 'booked')], $this->published()[1]);
    }

    public function test_a_confirmation_that_fails_publishes_nothing(): void
    {
        Event::fake([SlotChanged::class]);

        $this->hold('10:00')->assertCreated();
        $this->travel(11)->minutes();
        $this->confirm()->assertStatus(409);

        $this->assertCount(1, $this->published());
    }

    public function test_the_booking_goes_on_when_reverb_is_down(): void
    {
        Exceptions::fake();
        Broadcast::extend('down', fn () => new class extends Broadcaster
        {
            public function auth($request) {}

            public function validAuthenticationResponse($request, $result) {}

            public function broadcast(array $channels, $event, array $payload = []): void
            {
                throw new BroadcastException('Reverb is down.');
            }
        });
        config(['broadcasting.connections.down' => ['driver' => 'down'], 'broadcasting.default' => 'down']);

        $this->hold('10:00')->assertCreated();
        $this->hold('11:00')->assertCreated();
        $this->deleteJson('/api/booking/hold')->assertOk();
        $this->hold('10:00')->assertCreated();
        $this->confirm()->assertCreated();

        $this->assertSame(1, Appointment::query()->where('status', AppointmentStatus::Confirmed)->count());
        Exceptions::assertReported(BroadcastException::class);
    }

    public function test_the_booking_goes_on_when_reverb_has_no_keys(): void
    {
        Exceptions::fake();
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => null]);

        $this->hold('10:00')->assertCreated();
        $this->confirm()->assertCreated();

        Exceptions::assertReported(RuntimeException::class);
    }

    // Each published change as [channel, event, data], in order.
    private function published(): array
    {
        return Event::dispatched(SlotChanged::class)
            ->map(fn (array $arguments) => [$arguments[0]->broadcastOn()->name, $arguments[0]->broadcastAs(), $arguments[0]->broadcastWith()])
            ->values()
            ->all();
    }

    private function change(string $from, string $to, string $state, ?string $expiresAt = null, string $date = self::TUESDAY): array
    {
        return [
            'worker_id' => $this->laura->id,
            'starts_at' => BusinessTime::toUtc($date, $from)->toJSON(),
            'ends_at' => BusinessTime::toUtc($date, $to)->toJSON(),
            'state' => $state,
            'hold_expires_at' => $expiresAt,
        ];
    }

    private function confirm(): TestResponse
    {
        return $this->postJson('/api/booking/appointments', [
            'name' => 'Camila Rojas',
            'email' => 'camila@correo.com',
            'phone_country_id' => Country::query()->where('iso_code', 'CO')->value('id'),
            'phone' => '300 123 4567',
            'terms' => true,
        ]);
    }
}
