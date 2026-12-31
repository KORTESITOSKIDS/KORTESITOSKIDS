<?php

namespace Tests\Feature\Api\Business;

use App\Actions\Workers\InviteStaff;
use App\Models\Business;
use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BusinessHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        // Each save happens after the migration's second, as it does in real use.
        $this->travel(1)->minutes();
    }

    // Lunes a sábado de 9:00 am a 7:00 pm y domingo de 9:00 am a 5:00 pm, with the given days changed.
    private function week(array $changes = []): array
    {
        $week = [];
        foreach (range(1, 7) as $weekday) {
            $week[] = ['weekday' => $weekday, 'opens_at' => '09:00', 'closes_at' => $weekday === 7 ? '17:00' : '19:00', ...($changes[$weekday] ?? [])];
        }

        return $week;
    }

    private function version(): string
    {
        return Business::current()->loadSchedule()->hoursVersion();
    }

    private function save(User $user, array $hours, ?string $version = null)
    {
        return $this->actingAs($user)->putJson('/api/admin/business/hours', [
            'hours' => $hours,
            'expected_updated_at' => $version ?? $this->version(),
        ]);
    }

    private function hoursOf(int $weekday): array
    {
        $day = Business::current()->hours()->where('weekday', $weekday)->first();

        return [$day->opens_at ? substr($day->opens_at, 0, 5) : null, $day->closes_at ? substr($day->closes_at, 0, 5) : null];
    }

    // Someone of the team with their shifts, as the panel leaves them: [weekday, starts_at, ends_at].
    private function workerWith(string $name, array $shifts, bool $active = true): User
    {
        $member = User::factory()->worker()->create(['name' => $name, 'active' => $active]);
        $member->worker()->forceCreate(['worker_type_id' => $this->hairdresserId()]);

        return $this->withShifts($member, $shifts);
    }

    private function withShifts(User $member, array $shifts): User
    {
        foreach ($shifts as [$weekday, $startsAt, $endsAt]) {
            $member->worker->shifts()->create(['weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
        }

        return $member;
    }

    private function hairdresserId(): string
    {
        return WorkerType::query()->where('code', 'hairdresser')->value('id');
    }

    public function test_admin_saves_the_week_and_is_saved_as_editor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->save($admin, $this->week([1 => ['opens_at' => '08:00', 'closes_at' => '18:30'], 7 => ['opens_at' => null, 'closes_at' => null]]))
            ->assertOk()
            ->assertJsonPath('message', 'Horario guardado.')
            ->assertJsonPath('data.hours.0', ['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '18:30'])
            ->assertJsonPath('data.hours.6', ['weekday' => 7, 'opens_at' => null, 'closes_at' => null]);

        $this->assertSame(['08:00', '18:30'], $this->hoursOf(1));
        $this->assertSame([null, null], $this->hoursOf(7));
        $this->assertSame($admin->id, Business::current()->hours()->where('weekday', 1)->value('updated_by'));
    }

    public function test_the_public_sees_the_new_week(): void
    {
        $this->save(User::factory()->admin()->create(), $this->week([6 => ['opens_at' => '10:00', 'closes_at' => '14:00']]));

        $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('data.hours.5', ['weekday' => 6, 'opens_at' => '10:00', 'closes_at' => '14:00']);
    }

    public function test_the_business_can_be_closed_all_week(): void
    {
        $closed = array_fill_keys(range(1, 7), ['opens_at' => null, 'closes_at' => null]);

        $this->save(User::factory()->admin()->create(), $this->week($closed))->assertOk();

        $this->assertSame(0, Business::current()->hours()->whereNotNull('opens_at')->count());
    }

    public function test_a_day_that_closes_before_it_opens_is_rejected(): void
    {
        $this->save(User::factory()->admin()->create(), $this->week([1 => ['opens_at' => '15:00', 'closes_at' => '09:00']]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el lunes: la hora de cierre debe ser después de la de apertura.')
            ->assertJsonValidationErrors(['hours.0.closes_at']);

        $this->save(User::factory()->admin()->create(), $this->week([3 => ['opens_at' => '10:00', 'closes_at' => '10:00']]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el miércoles: la hora de cierre debe ser después de la de apertura.');

        $this->assertSame(['09:00', '19:00'], $this->hoursOf(1));
    }

    public function test_a_day_with_only_one_time_is_rejected(): void
    {
        $this->save(User::factory()->admin()->create(), $this->week([2 => ['closes_at' => null]]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el martes: elige la hora de apertura y la de cierre, o márcalo como cerrado.')
            ->assertJsonValidationErrors(['hours.1.closes_at']);
    }

    public function test_only_times_from_the_list_are_accepted(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['09:15', '05:30', '22:30', '9:00', '09:00:00', 'abc', 900] as $time) {
            $this->save($admin, $this->week([1 => ['opens_at' => $time]]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['hours.0.opens_at' => 'Elige una hora de la lista: cada 30 minutos, de 6:00 am a 10:00 pm.']);
        }

        $this->save($admin, $this->week([1 => ['opens_at' => '06:00', 'closes_at' => '22:00']]))->assertOk();
        $this->assertSame(['06:00', '22:00'], $this->hoursOf(1));
    }

    public function test_the_week_needs_its_seven_days_once(): void
    {
        $admin = User::factory()->admin()->create();

        $this->save($admin, array_slice($this->week(), 0, 6))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Envía los 7 días de la semana.');

        $repeated = $this->week();
        $repeated[6]['weekday'] = 1;
        $this->save($admin, $repeated)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cada día de la semana va una sola vez.');

        $missingTime = $this->week();
        unset($missingTime[0]['closes_at']);
        $this->save($admin, $missingTime)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Falta la hora de cierre.');
    }

    public function test_a_screen_loaded_before_another_change_gets_a_conflict(): void
    {
        $sofia = User::factory()->admin()->create();
        $ana = User::factory()->admin()->create();
        $anasVersion = $this->version();

        $this->save($sofia, $this->week([7 => ['closes_at' => '15:00']]), $anasVersion)->assertOk();
        $this->travel(1)->minutes();

        $this->save($ana, $this->week([1 => ['opens_at' => '10:00']]), $anasVersion)
            ->assertConflict()
            ->assertJsonPath('message', 'Otra persona cambió el horario mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.');

        $this->assertSame(['09:00', '15:00'], $this->hoursOf(7));
        $this->assertSame(['09:00', '19:00'], $this->hoursOf(1));

        $this->save($ana, $this->week([1 => ['opens_at' => '10:00'], 7 => ['closes_at' => '15:00']]))->assertOk();
        $this->assertSame(['10:00', '19:00'], $this->hoursOf(1));
    }

    public function test_the_version_is_required(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/admin/business/hours', ['hours' => $this->week()])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Recarga la página para ver el horario actual.');
    }

    public function test_shifts_left_outside_are_named_and_kept(): void
    {
        $laura = $this->workerWith('Laura Gómez', [[1, '09:00', '13:00'], [7, '10:00', '16:00']]);
        $andres = $this->workerWith('Andrés Ruiz', [[6, '09:00', '19:00']]);
        $this->workerWith('Valentina Ríos', [[1, '09:00', '13:00'], [6, '09:00', '17:00']]);

        $this->save(User::factory()->admin()->create(), $this->week([6 => ['closes_at' => '17:00'], 7 => ['opens_at' => null, 'closes_at' => null]]))
            ->assertOk()
            ->assertJsonPath('message', 'Horario guardado. Andrés Ruiz y Laura Gómez tienen franjas por fuera del nuevo horario; revísalas en «Equipo».');

        $this->assertSame(2, $laura->worker->shifts()->count());
        $this->assertSame(1, $andres->worker->shifts()->count());
    }

    public function test_the_message_stays_when_every_shift_still_fits(): void
    {
        $this->workerWith('Laura Gómez', [[1, '10:00', '13:00'], [7, '10:00', '16:00']]);

        $this->save(User::factory()->admin()->create(), $this->week([1 => ['opens_at' => '10:00']]))
            ->assertOk()
            ->assertJsonPath('message', 'Horario guardado.');
    }

    public function test_more_than_three_people_are_counted(): void
    {
        foreach (['Laura Gómez', 'Andrés Ruiz', 'Valentina Ríos', 'Pedro Díaz'] as $name) {
            $this->workerWith($name, [[7, '10:00', '16:00']]);
        }

        $this->save(User::factory()->admin()->create(), $this->week([7 => ['opens_at' => null, 'closes_at' => null]]))
            ->assertOk()
            ->assertJsonPath('message', 'Horario guardado. 4 personas tienen franjas por fuera del nuevo horario; revísalas en «Equipo».');
    }

    public function test_pending_people_are_named_and_deactivated_ones_are_not(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        app(InviteStaff::class)->handle(['name' => 'Valentina Ríos', 'email' => 'valentina@correo.com', 'role' => 'worker', 'worker_type_id' => $this->hairdresserId()], $admin);
        $this->withShifts(User::query()->where('email', 'valentina@correo.com')->firstOrFail(), [[7, '10:00', '16:00']]);
        $this->workerWith('Andrés Ruiz', [[7, '10:00', '16:00']], active: false);

        $this->save($admin, $this->week([7 => ['opens_at' => null, 'closes_at' => null]]))
            ->assertOk()
            ->assertJsonPath('message', 'Horario guardado. Valentina Ríos tiene franjas por fuera del nuevo horario; revísalas en «Equipo».');
    }

    public function test_only_admins_save_the_hours(): void
    {
        $this->putJson('/api/admin/business/hours', ['hours' => $this->week(), 'expected_updated_at' => $this->version()])
            ->assertUnauthorized();

        $this->save(User::factory()->worker()->create(), $this->week([1 => ['opens_at' => '10:00']]))->assertForbidden();
        $this->save(User::factory()->create(), $this->week([1 => ['opens_at' => '10:00']]))->assertForbidden();

        $this->assertSame(['09:00', '19:00'], $this->hoursOf(1));
    }
}
