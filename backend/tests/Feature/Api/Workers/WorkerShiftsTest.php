<?php

namespace Tests\Feature\Api\Workers;

use App\Models\Business;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkerShiftsTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const ENDPOINT_SHIFTS = '/api/admin/workers/shifts/';

    private function shift(int $weekday, string $startsAt, string $endsAt): array
    {
        return ['weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt];
    }

    private function save(User $member, array $shifts, ?User $admin = null, string|false|null $version = false)
    {
        $member->load('worker.shifts');

        return $this->fromFrontend()->actingAs($admin ?? $this->admin)->putJson(self::ENDPOINT_SHIFTS.$member->id, [
            'shifts' => $shifts,
            'expected_updated_at' => $version === false ? $member->worker?->shiftsVersion() : $version,
        ]);
    }

    private function shiftsOf(User $member): array
    {
        return $member->worker->shifts()->get()
            ->map(fn ($shift) => [$shift->weekday, substr($shift->starts_at, 0, 5), substr($shift->ends_at, 0, 5)])->all();
    }

    public function test_admin_saves_the_week_of_a_worker(): void
    {
        $laura = $this->hiredWorker();

        $this->save($laura, [$this->shift(6, '10:00', '14:00'), $this->shift(1, '14:00', '19:00'), $this->shift(1, '09:00', '13:00')])
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos el horario de Laura Gómez.')
            ->assertJsonPath('data.shifts', [
                ['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '13:00', 'outside_hours' => false],
                ['weekday' => 1, 'starts_at' => '14:00', 'ends_at' => '19:00', 'outside_hours' => false],
                ['weekday' => 6, 'starts_at' => '10:00', 'ends_at' => '14:00', 'outside_hours' => false],
            ])
            ->assertJsonPath('data.shifts_updated_at', now()->toISOString());

        $this->assertSame([[1, '09:00', '13:00'], [1, '14:00', '19:00'], [6, '10:00', '14:00']], $this->shiftsOf($laura));
        $this->assertSame([$this->admin->id], $laura->worker->shifts()->pluck('updated_by')->unique()->values()->all());
    }

    public function test_the_person_page_shows_the_shifts(): void
    {
        $laura = $this->hiredWorker();
        $this->save($laura, [$this->shift(2, '09:00', '12:00')])->assertOk();

        $this->getJson('/api/admin/workers/'.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.shifts', [['weekday' => 2, 'starts_at' => '09:00', 'ends_at' => '12:00', 'outside_hours' => false]])
            ->assertJsonPath('data.shifts_updated_at', now()->toISOString());
    }

    public function test_the_page_marks_the_shifts_the_business_hours_no_longer_cover(): void
    {
        $laura = $this->hiredWorker();
        $this->save($laura, [$this->shift(1, '09:00', '13:00'), $this->shift(6, '14:00', '19:00'), $this->shift(7, '10:00', '12:00')])->assertOk();
        Business::current()->hours()->where('weekday', 6)->update(['closes_at' => '17:00']);
        Business::current()->hours()->where('weekday', 7)->update(['opens_at' => null, 'closes_at' => null]);

        $this->getJson('/api/admin/workers/'.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.shifts.*.outside_hours', [false, true, true]);

        $this->assertSame([[1, '09:00', '13:00'], [6, '14:00', '19:00'], [7, '10:00', '12:00']], $this->shiftsOf($laura));
    }

    public function test_each_save_replaces_the_week_and_an_empty_week_is_all_days_off(): void
    {
        $laura = $this->hiredWorker();
        $this->save($laura, [$this->shift(1, '09:00', '13:00'), $this->shift(3, '09:00', '13:00')])->assertOk();
        $this->travel(1)->minutes();

        $this->save($laura, [$this->shift(3, '10:00', '18:00')])->assertOk();
        $this->assertSame([[3, '10:00', '18:00']], $this->shiftsOf($laura));
        $this->travel(1)->minutes();

        $this->save($laura, [])
            ->assertOk()
            ->assertJsonPath('data.shifts', [])
            ->assertJsonPath('data.shifts_updated_at', null);
        $this->assertSame([], $this->shiftsOf($laura));
    }

    public function test_a_shift_that_ends_before_it_starts_is_rejected(): void
    {
        $laura = $this->hiredWorker();

        $this->save($laura, [$this->shift(1, '09:00', '12:00'), $this->shift(2, '15:00', '10:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el martes: cada franja debe terminar después de empezar.')
            ->assertJsonValidationErrors(['shifts.1.ends_at']);

        $this->save($laura, [$this->shift(3, '10:00', '10:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el miércoles: cada franja debe terminar después de empezar.');

        $this->assertSame([], $this->shiftsOf($laura));
    }

    public function test_shifts_that_overlap_or_touch_are_rejected(): void
    {
        $laura = $this->hiredWorker();
        $message = 'Revisa el lunes: las franjas no pueden cruzarse ni quedar pegadas. Si van seguidas, únelas en una sola.';

        foreach ([['13:00', '15:00'], ['12:00', '15:00'], ['09:00', '11:00'], ['10:00', '11:00']] as [$startsAt, $endsAt]) {
            $this->save($laura, [$this->shift(1, '09:00', '13:00'), $this->shift(1, $startsAt, $endsAt)])
                ->assertUnprocessable()
                ->assertJsonPath('message', $message);
        }

        $this->save($laura, [$this->shift(1, '09:00', '13:00'), $this->shift(1, '13:30', '15:00')])->assertOk();
        $this->assertSame([[1, '09:00', '13:00'], [1, '13:30', '15:00']], $this->shiftsOf($laura));
    }

    public function test_up_to_six_shifts_per_day(): void
    {
        $laura = $this->hiredWorker();
        $six = array_map(fn (int $hour) => $this->shift(1, sprintf('%02d:00', $hour), sprintf('%02d:30', $hour)), range(9, 14));

        $this->save($laura, [...$six, $this->shift(1, '16:00', '17:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Puedes marcar hasta 6 franjas por día.');

        $this->save($laura, [...$six, $this->shift(2, '16:00', '17:00')])->assertOk();
        $this->assertCount(7, $this->shiftsOf($laura));
    }

    public function test_a_shift_outside_the_business_hours_is_rejected(): void
    {
        $laura = $this->hiredWorker();

        $this->save($laura, [$this->shift(1, '08:00', '12:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el lunes: la franja queda fuera del horario del local.')
            ->assertJsonValidationErrors(['shifts.0.starts_at']);

        $this->save($laura, [$this->shift(1, '09:00', '12:00'), $this->shift(7, '15:00', '18:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el domingo: la franja queda fuera del horario del local.')
            ->assertJsonValidationErrors(['shifts.1.ends_at']);

        $this->save($laura, [$this->shift(1, '09:00', '19:00'), $this->shift(7, '09:00', '17:00')])->assertOk();
    }

    public function test_a_saved_shift_the_business_hours_no_longer_cover_does_not_block_other_days(): void
    {
        $laura = $this->hiredWorker();
        $this->save($laura, [$this->shift(6, '14:00', '19:00'), $this->shift(7, '10:00', '12:00')])->assertOk();
        Business::current()->hours()->where('weekday', 6)->update(['closes_at' => '17:00']);
        Business::current()->hours()->where('weekday', 7)->update(['opens_at' => null, 'closes_at' => null]);
        $this->travel(1)->minutes();

        $this->save($laura, [$this->shift(4, '09:00', '13:00'), $this->shift(6, '14:00', '19:00'), $this->shift(7, '10:00', '12:00')])
            ->assertOk()
            ->assertJsonPath('data.shifts.*.outside_hours', [false, true, true]);
        $this->travel(1)->minutes();

        $this->save($laura, [$this->shift(4, '09:00', '13:00'), $this->shift(6, '14:00', '17:00'), $this->shift(7, '10:00', '12:00')])
            ->assertOk()
            ->assertJsonPath('data.shifts.*.outside_hours', [false, false, true]);

        $this->assertSame([[4, '09:00', '13:00'], [6, '14:00', '17:00'], [7, '10:00', '12:00']], $this->shiftsOf($laura));
    }

    public function test_a_changed_shift_must_fit_the_business_hours(): void
    {
        $laura = $this->hiredWorker();
        $this->save($laura, [$this->shift(6, '14:00', '19:00')])->assertOk();
        Business::current()->hours()->where('weekday', 6)->update(['closes_at' => '17:00']);
        $this->travel(1)->minutes();

        foreach ([[6, '14:00', '18:00'], [6, '09:00', '19:00'], [7, '14:00', '19:00']] as [$weekday, $startsAt, $endsAt]) {
            $this->save($laura, [$this->shift($weekday, $startsAt, $endsAt)])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['shifts.0.ends_at']);
        }

        $this->save($laura, [$this->shift(6, '14:00', '19:00'), $this->shift(6, '09:00', '12:00')])->assertOk();
        $this->assertSame([[6, '09:00', '12:00'], [6, '14:00', '19:00']], $this->shiftsOf($laura));
    }

    public function test_a_shift_on_a_day_the_business_is_closed_is_rejected(): void
    {
        Business::current()->hours()->where('weekday', 7)->update(['opens_at' => null, 'closes_at' => null]);
        $laura = $this->hiredWorker();

        $this->save($laura, [$this->shift(7, '10:00', '12:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Revisa el domingo: ese día el local está cerrado.')
            ->assertJsonValidationErrors(['shifts.0.weekday']);
    }

    public function test_only_times_from_the_list_and_real_days_are_accepted(): void
    {
        $laura = $this->hiredWorker();

        foreach (['09:15', '05:30', '22:30', '9:00', '09:00:00', 'abc', 900] as $time) {
            $this->save($laura, [$this->shift(1, $time, '12:00')])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['shifts.0.starts_at' => 'Elige una hora de la lista: cada 30 minutos, de 6:00 am a 10:00 pm.']);
        }

        foreach ([0, 8, 'lunes'] as $weekday) {
            $this->save($laura, [$this->shift(1, '09:00', '12:00'), ['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '12:00']])
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Elige un día de lunes a domingo.');
        }

        $this->save($laura, [['weekday' => 1, 'starts_at' => '09:00']])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Falta la hora de fin.');
    }

    public function test_the_week_must_be_a_list_of_shifts(): void
    {
        $laura = $this->hiredWorker();

        $this->save($laura, ['lunes' => $this->shift(1, '09:00', '13:00')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Envía las franjas de la semana.')
            ->assertJsonValidationErrors(['shifts']);

        $this->assertSame([], $this->shiftsOf($laura));
    }

    public function test_a_screen_loaded_before_another_change_gets_a_conflict(): void
    {
        $laura = $this->hiredWorker();
        $sofia = User::factory()->admin()->create(['name' => 'Sofía Admin']);
        $message = 'Otra persona cambió el horario de Laura Gómez mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.';

        $this->save($laura, [$this->shift(1, '09:00', '13:00')], $sofia, null)->assertOk();
        $this->travel(1)->minutes();

        $this->save($laura, [$this->shift(2, '09:00', '13:00')], version: null)
            ->assertConflict()
            ->assertJsonPath('message', $message);

        $anasVersion = $laura->worker->shiftsVersion();
        $this->save($laura, [], $sofia)->assertOk();
        $this->travel(1)->minutes();

        $this->save($laura, [$this->shift(2, '09:00', '13:00')], version: $anasVersion)
            ->assertConflict()
            ->assertJsonPath('message', $message);

        $this->assertSame([], $this->shiftsOf($laura));
    }

    public function test_the_version_is_required(): void
    {
        $laura = $this->hiredWorker();

        $this->fromFrontend()->actingAs($this->admin)->putJson(self::ENDPOINT_SHIFTS.$laura->id, ['shifts' => []])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Recarga la página para ver el horario actual.');
    }

    public function test_a_pending_or_deactivated_worker_gets_their_shifts(): void
    {
        $this->invitationCode();
        $pending = User::query()->where('email', 'laura@correo.com')->firstOrFail();
        $valentina = $this->hiredWorker(['name' => 'Valentina Ruiz', 'email' => 'valentina@correo.com', 'active' => false]);

        $this->save($pending, [$this->shift(1, '09:00', '13:00')])->assertOk()->assertJsonPath('data.status', 'pending');
        $this->save($valentina, [$this->shift(1, '09:00', '13:00')])->assertOk()->assertJsonPath('data.status', 'inactive');
    }

    public function test_admins_have_no_shifts(): void
    {
        $sofia = User::factory()->admin()->create();

        $this->save($sofia, [])->assertNotFound();
        $this->save($this->hiredWorker(), [], version: null)->assertOk();
        $this->fromFrontend()->putJson(self::ENDPOINT_SHIFTS.Str::uuid7(), ['shifts' => [], 'expected_updated_at' => null])
            ->assertNotFound();
    }

    public function test_only_admins_save_shifts(): void
    {
        $laura = $this->hiredWorker();
        $body = ['shifts' => [$this->shift(1, '09:00', '13:00')], 'expected_updated_at' => null];

        $this->fromFrontend()->putJson(self::ENDPOINT_SHIFTS.$laura->id, $body)->assertUnauthorized();
        $this->actingAs($laura)->putJson(self::ENDPOINT_SHIFTS.$laura->id, $body)->assertForbidden();
        $this->actingAs(User::factory()->create())->putJson(self::ENDPOINT_SHIFTS.$laura->id, $body)->assertForbidden();

        $this->assertSame(0, Worker::query()->whereKey($laura->worker->id)->firstOrFail()->shifts()->count());
    }
}
