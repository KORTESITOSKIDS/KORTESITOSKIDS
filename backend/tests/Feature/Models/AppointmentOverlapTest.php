<?php

namespace Tests\Feature\Models;

use App\Actions\Booking\FindDaySlots;
use App\Actions\Booking\HoldSlot;
use App\Enums\AppointmentStatus;
use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Worker;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Actions\Booking\BuildsBookingWeek;
use Tests\Feature\Actions\Booking\UsesPostgres;
use Tests\TestCase;

// The database's own guard against double bookings, without the code's checks.
#[Group('pgsql')]
class AppointmentOverlapTest extends TestCase
{
    use BuildsBookingWeek;
    use UsesPostgres;

    private const TUESDAY = '2027-01-05';

    private Worker $laura;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usePostgres();
        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[2, '09:00', '12:00']]);
    }

    public function test_two_appointments_of_a_worker_that_overlap_are_rejected(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '11:00');

        $this->assertRejected(fn () => $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:30', '11:00', holdMinutes: 5));
        $this->assertRejected(fn () => $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '09:30', '10:30'));
    }

    public function test_an_expired_hold_still_blocks_until_it_is_deleted(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: -1);

        $this->assertRejected(fn () => $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: 5));
    }

    public function test_times_that_touch_another_worker_and_a_cancelled_appointment_are_allowed(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '10:30');
        $this->appointment($this->laura, AppointmentStatus::Confirmed, self::TUESDAY, '10:30', '11:00');
        $this->appointment($this->worker('Valentina'), AppointmentStatus::Confirmed, self::TUESDAY, '10:00', '10:30');
        $this->appointment($this->laura, AppointmentStatus::Cancelled, self::TUESDAY, '10:00', '10:30');

        $this->assertSame(4, Appointment::query()->count());
    }

    public function test_when_the_code_lets_a_clash_through_the_database_answers_it_was_booked(): void
    {
        $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, '10:00', '10:30', holdMinutes: 5);
        $startsAt = BusinessTime::toUtc(self::TUESDAY, '10:00');
        $this->app->instance(FindDaySlots::class, new class($startsAt) extends FindDaySlots
        {
            public function __construct(private readonly CarbonImmutable $free) {}

            public function handle(Worker $worker, Service $service, string $date, ?string $ignoring = null, bool $withNotice = true): array
            {
                return ['slots' => [['starts_at' => $this->free, 'state' => 'free']]];
            }
        });
        $session = new Store('prueba', new ArraySessionHandler(10));

        try {
            app(HoldSlot::class)->handle($session, $this->laura, $this->service(30), $startsAt);
            $this->fail('The database let the clash through.');
        } catch (ApiException $error) {
            $this->assertSame([409, 'Esta hora ya fue reservada. Elige otra.'], [$error->getStatusCode(), $error->getMessage()]);
        }

        $this->assertSame(1, Appointment::query()->count());
        $this->assertNull($session->get(HoldSlot::SESSION_KEY));
    }

    private function assertRejected(callable $insert): void
    {
        try {
            $insert();
            $this->fail('The database saved two appointments that overlap.');
        } catch (QueryException $error) {
            $this->assertSame('23P01', $error->errorInfo[0]);
        }
    }
}
