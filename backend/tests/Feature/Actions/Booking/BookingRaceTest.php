<?php

namespace Tests\Feature\Actions\Booking;

use App\Actions\Booking\HoldSlot;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Country;
use App\Models\Worker;
use App\Support\BusinessTime;
use Illuminate\Process\Pool;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

// Clients at the same instant, each in its own process and connection, as separate requests would be.
#[Group('pgsql')]
class BookingRaceTest extends TestCase
{
    use BuildsBookingWeek;
    use UsesPostgres;

    private const TUESDAY = '2027-01-05';

    private const HELD = 'Otra persona está reservando esta hora. Elige otra.';

    private const TIMES = [['09:00', '09:30'], ['10:00', '10:30'], ['11:00', '11:30']];

    private Worker $laura;

    private Worker $valentina;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usePostgres();
        $this->at('2027-01-04', '07:00');
        $this->laura = $this->worker('Laura', [[2, '09:00', '12:00']]);
        $this->valentina = $this->worker('Valentina', [[2, '09:00', '12:00']]);
        $this->offers($this->laura, $this->service(30));
        $this->offers($this->valentina, $this->service(30));
    }

    public function test_four_clients_holding_the_same_time_at_once_leave_one_hold_and_a_clear_answer(): void
    {
        foreach (['09:00', '09:30', '10:00', '10:30', '11:00'] as $time) {
            $answers = $this->race(array_fill(0, 4, $this->holdJob($this->laura, $time)));

            $this->assertSame([201, 409, 409, 409], $this->statuses($answers), "{$time}: ".json_encode($answers));
            $this->assertSame([self::HELD], collect($answers)->where('status', 409)->pluck('message')->unique()->values()->all());
        }

        $this->assertSame(5, Appointment::query()->where('status', AppointmentStatus::Held)->count());
    }

    public function test_two_clients_swapping_workers_at_once_both_get_their_new_time(): void
    {
        foreach (self::TIMES as [$from, $to]) {
            $camila = $this->appointment($this->valentina, AppointmentStatus::Held, self::TUESDAY, $from, $to, holdMinutes: -1);
            $paula = $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, $from, $to, holdMinutes: -1);

            $answers = $this->race([
                $this->holdJob($this->laura, $from, [HoldSlot::SESSION_KEY => $camila->id]),
                $this->holdJob($this->valentina, $from, [HoldSlot::SESSION_KEY => $paula->id]),
            ]);

            $this->assertSame([201, 201], $this->statuses($answers), "{$from}: ".json_encode($answers));
            $this->assertSame(0, Appointment::query()->whereKey([$camila->id, $paula->id])->count());
        }

        $this->assertSame(6, Appointment::query()->where('status', AppointmentStatus::Held)->count());
    }

    public function test_a_double_tap_on_confirm_saves_one_appointment(): void
    {
        foreach (self::TIMES as [$from, $to]) {
            $hold = $this->appointment($this->laura, AppointmentStatus::Held, self::TUESDAY, $from, $to, holdMinutes: 5);
            $tap = ['action' => 'confirm', 'session' => [HoldSlot::SESSION_KEY => $hold->id], 'client' => $this->client()];

            $answers = $this->race([$tap, $tap]);

            $this->assertSame([201, 409], $this->statuses($answers), "{$from}: ".json_encode($answers));
            $this->assertSame(AppointmentStatus::Confirmed, $hold->fresh()->status);
            $this->assertSame(1, $hold->versions()->count());
        }
    }

    /**
     * Starts one process per job; they all wait at the start line and leave together.
     *
     * @return list<array{status: int, message?: string}>
     */
    private function race(array $jobs): array
    {
        $startLine = random_int(1, 2_000_000_000);
        DB::select('select pg_advisory_lock(?)', [$startLine]);

        $clients = Process::pool(function (Pool $pool) use ($jobs, $startLine) {
            foreach ($jobs as $job) {
                $pool->command([PHP_BINARY, __DIR__.'/race-client.php', json_encode([...$job, 'now' => now()->toJSON(), 'start_line' => $startLine])]);
            }
        })->start();

        $this->waitAtTheStartLine($startLine, count($jobs));
        DB::select('select pg_advisory_unlock(?)', [$startLine]);

        return $clients->wait()->collect()
            ->map(fn (ProcessResult $client) => json_decode($client->output(), true) ?? ['status' => 0, 'message' => $client->errorOutput().$client->output()])
            ->values()
            ->all();
    }

    private function waitAtTheStartLine(int $startLine, int $clients): void
    {
        $deadline = microtime(true) + 30;
        while (DB::selectOne("select count(*) as waiting from pg_locks where locktype = 'advisory' and objid::bigint = ? and not granted", [$startLine])->waiting < $clients) {
            if (microtime(true) > $deadline) {
                $this->fail('The clients never reached the start line.');
            }
            usleep(20_000);
        }
    }

    private function holdJob(Worker $worker, string $time, array $session = []): array
    {
        return [
            'action' => 'hold',
            'session' => $session,
            'worker' => $worker->id,
            'service' => 'servicio-30',
            'starts_at' => BusinessTime::toUtc(self::TUESDAY, $time)->toJSON(),
        ];
    }

    private function client(): array
    {
        return [
            'client_name' => 'Camila Rojas',
            'client_phone' => '3001234567',
            'client_phone_country_id' => Country::query()->where('iso_code', 'CO')->value('id'),
            'client_email' => 'camila@correo.com',
        ];
    }

    private function statuses(array $answers): array
    {
        return collect($answers)->pluck('status')->sort()->values()->all();
    }
}
