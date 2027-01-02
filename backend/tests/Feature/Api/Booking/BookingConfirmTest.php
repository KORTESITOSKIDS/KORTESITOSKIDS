<?php

namespace Tests\Feature\Api\Booking;

use App\Actions\Booking\HoldSlot;
use App\Enums\AppointmentAction;
use App\Enums\AppointmentStatus;
use App\Http\Requests\Booking\BookingScheduleRequest;
use App\Http\Requests\Booking\BookingWorkersRequest;
use App\Models\Appointment;
use App\Models\Country;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class BookingConfirmTest extends TestCase
{
    use BuildsBookingWeek;
    use HoldsSlots;
    use RefreshDatabase;

    private const EXPIRED = 'Se acabó el tiempo para confirmar. Elige el horario otra vez.';

    private const NOT_OFFERED = 'Ese horario ya no se puede reservar.';

    public function test_the_client_confirms_their_hold_with_the_price_of_this_moment(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->service(30)->forceFill(['price' => 42000])->save();

        $this->confirm()
            ->assertCreated()
            ->assertJsonPath('message', 'Tu cita quedó reservada.')
            ->assertJsonPath('data', [
                'id' => Appointment::query()->sole()->id,
                'service' => ['slug' => 'servicio-30', 'name' => 'Servicio de 30'],
                'worker' => ['id' => $this->laura->id, 'name' => 'Laura'],
                'starts_at' => '2027-01-05T15:00:00.000000Z',
                'ends_at' => '2027-01-05T15:30:00.000000Z',
                'duration_min' => 30,
                'price' => 42000,
                'client_name' => 'Camila Rojas',
                'reminder_at' => '2027-01-05T13:00:00.000000Z',
            ]);

        $appointment = Appointment::query()->sole();
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertSame(['3001234567', 'camila@correo.com'], [$appointment->client_phone, $appointment->client_email]);
        $this->assertNull($appointment->user_id);
        $this->assertNull($appointment->hold_expires_at);
        $this->assertTrue($appointment->terms_accepted_at->equalTo(now()));
        $this->assertTrue($appointment->confirmed_at->equalTo(now()));
        $this->assertNull(session(HoldSlot::SESSION_KEY));

        $version = $appointment->versions()->sole();
        $this->assertSame([1, AppointmentAction::Confirmed, AppointmentStatus::Confirmed, $this->laura->id, null], [
            $version->version, $version->action, $version->status, $version->worker_id, $version->changed_by,
        ]);
        $this->assertTrue($version->reminder_at->equalTo($appointment->reminder_at));

        $this->browser('otra-mama');
        $this->assertSame('booked', $this->states()['10:00']);
    }

    public function test_a_live_hold_confirms_even_inside_the_two_hours_but_without_reminder(): void
    {
        $this->at(self::TUESDAY, '07:55');
        $this->hold('10:00')->assertCreated();

        $this->at(self::TUESDAY, '08:03');
        $this->confirm()->assertCreated()->assertJsonPath('data.reminder_at', null);

        $this->assertNull(Appointment::query()->sole()->reminder_at);
    }

    public function test_an_expired_hold_cannot_be_confirmed(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->travel(10)->minutes();

        $this->confirm()->assertStatus(409)->assertJsonPath('message', self::EXPIRED);
        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
    }

    public function test_without_a_hold_there_is_nothing_to_confirm(): void
    {
        $this->confirm()->assertStatus(409)->assertJsonPath('message', self::EXPIRED);
        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_another_session_cannot_confirm_the_clients_hold(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->browser('otra-mama');
        $this->confirm()->assertStatus(409)->assertJsonPath('message', self::EXPIRED);

        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
    }

    public function test_a_confirmed_hold_cannot_be_confirmed_twice(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->confirm()->assertCreated();

        $this->confirm()->assertStatus(409);
        $this->assertSame(1, Appointment::query()->sole()->versions()->count());
    }

    public function test_a_service_or_a_worker_that_changed_after_holding_sends_the_client_back(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->service(30)->forceFill(['active' => false])->save();
        $this->confirm()->assertStatus(422)
            ->assertJsonPath('message', BookingWorkersRequest::SERVICE_GONE)
            ->assertJsonValidationErrors(['service']);
        $this->service(30)->forceFill(['active' => true])->save();

        $this->laura->user->forceFill(['active' => false])->save();
        $this->confirm()->assertStatus(422)->assertJsonValidationErrors(['worker']);
        $this->laura->user->forceFill(['active' => true])->save();

        $this->laura->services()->detach($this->service(30)->id);
        $this->confirm()->assertStatus(422)
            ->assertJsonPath('message', BookingScheduleRequest::WORKER_GONE)
            ->assertJsonValidationErrors(['worker']);

        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
        $this->assertNotNull(session(HoldSlot::SESSION_KEY));
    }

    public function test_a_shift_that_changed_after_holding_sends_the_client_back_to_choose_a_time(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->laura->shifts()->update(['starts_at' => '11:00']);

        $this->confirm()->assertStatus(422)
            ->assertJsonPath('message', self::NOT_OFFERED)
            ->assertJsonValidationErrors(['starts_at']);
    }

    public function test_a_day_that_closed_after_holding_sends_the_client_back_to_choose_a_time(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->specialDate(self::TUESDAY, null, null, 'Inventario');

        $this->confirm()->assertStatus(422)->assertJsonValidationErrors(['starts_at']);
    }

    public function test_a_service_whose_duration_changed_sends_the_client_back_to_choose_a_time(): void
    {
        $this->hold('10:00')->assertCreated();
        Service::query()->where('slug', 'servicio-30')->update(['duration_min' => 60]);

        $this->confirm()->assertStatus(422)->assertJsonValidationErrors(['starts_at']);
        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
    }

    public function test_the_client_data_is_checked_and_the_hold_stays(): void
    {
        $this->hold('10:00')->assertCreated();

        $this->confirm(['terms' => false])->assertStatus(422)
            ->assertJsonPath('message', 'Debes aceptar la autorización de tratamiento de datos.')
            ->assertJsonValidationErrors(['terms']);
        $this->confirm(['name' => '', 'email' => 'camila', 'phone' => '300123'])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone']);
        $this->confirm(['name' => str_repeat('a', 101)])->assertStatus(422)->assertJsonValidationErrors(['name']);
        $this->confirm(['phone_country_id' => 99999])->assertStatus(422)->assertJsonValidationErrors(['phone_country_id']);

        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
        $this->assertNotNull(session(HoldSlot::SESSION_KEY));
    }

    public function test_a_call_from_outside_the_app_cannot_confirm(): void
    {
        $this->hold('10:00')->assertCreated();
        $this->withHeader('Origin', 'https://otro-sitio.com');

        $this->confirm()->assertStatus(419)->assertJsonPath('message', 'Tu sesión expiró. Intenta de nuevo.');
        $this->assertSame(AppointmentStatus::Held, Appointment::query()->sole()->status);
    }

    public function test_one_session_gets_ten_confirmations_a_minute_apart_from_its_holds(): void
    {
        foreach (range(1, 10) as $try) {
            $this->hold($try % 2 ? '10:00' : '10:30')->assertCreated();
        }
        foreach (range(1, 10) as $try) {
            $this->confirm(['terms' => false])->assertStatus(422);
        }

        $this->confirm()->assertStatus(429);
    }

    private function confirm(array $data = []): TestResponse
    {
        return $this->postJson('/api/booking/appointments', [
            'name' => 'Camila Rojas',
            'email' => ' Camila@Correo.com ',
            'phone_country_id' => Country::query()->where('iso_code', 'CO')->value('id'),
            'phone' => '300 123 4567',
            'terms' => true,
            ...$data,
        ]);
    }
}
