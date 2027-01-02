<?php

namespace Tests\Feature\Models;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\TestCase;

class AppointmentPruneTest extends TestCase
{
    use BuildsBookingWeek;
    use RefreshDatabase;

    public function test_the_hourly_cleanup_deletes_only_holds_that_expired(): void
    {
        $this->at('2027-01-04', '07:00');
        $laura = $this->worker('Laura');
        $expired = $this->appointment($laura, AppointmentStatus::Held, '2027-01-05', '09:00', '09:30', holdMinutes: -1);
        $live = $this->appointment($laura, AppointmentStatus::Held, '2027-01-05', '10:00', '10:30', holdMinutes: 5);
        $confirmed = $this->appointment($laura, AppointmentStatus::Confirmed, '2027-01-05', '11:00', '11:30');

        $this->artisan('model:prune', ['--model' => [Appointment::class]])->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($live);
        $this->assertModelExists($confirmed);
    }

    public function test_the_cleanup_runs_every_hour(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'model:prune'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }
}
