<?php

namespace Tests\Feature\Api\Business;

use App\Models\Business;
use App\Models\BusinessSpecialDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpecialDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromFrontend();
        // 10:00 am of December 1 in Bogotá.
        $this->travelTo(Carbon::parse('2026-12-01 15:00:00', 'UTC'));
    }

    private function mark(string $date, string $reason = 'Navidad', ?string $opensAt = null, ?string $closesAt = null): BusinessSpecialDate
    {
        return Business::current()->specialDates()->create(['date' => $date, 'reason' => $reason, 'opens_at' => $opensAt, 'closes_at' => $closesAt]);
    }

    private function day(array $changes = []): array
    {
        return ['date' => '2026-12-25', 'reason' => 'Navidad', 'opens_at' => null, 'closes_at' => null, ...$changes];
    }

    private function create(User $user, array $day)
    {
        return $this->actingAs($user)->postJson('/api/admin/business/special-dates', $day);
    }

    private function change(User $user, BusinessSpecialDate $specialDate, array $day, ?string $version = null)
    {
        return $this->actingAs($user)->putJson("/api/admin/business/special-dates/{$specialDate->id}", [
            ...$day,
            'expected_updated_at' => $version ?? $specialDate->fresh()->updated_at->toISOString(),
        ]);
    }

    public function test_admin_marks_a_closed_day_and_is_saved_as_editor(): void
    {
        $ana = User::factory()->admin()->create();

        $this->create($ana, $this->day())
            ->assertCreated()
            ->assertJsonPath('message', 'Día especial guardado.')
            ->assertJsonPath('data.date', '2026-12-25')
            ->assertJsonPath('data.reason', 'Navidad')
            ->assertJsonPath('data.opens_at', null)
            ->assertJsonPath('data.closes_at', null);

        $this->assertDatabaseHas('business_special_dates', ['reason' => 'Navidad', 'opens_at' => null, 'updated_by' => $ana->id]);
    }

    public function test_admin_marks_a_day_with_its_own_hours(): void
    {
        $this->create(User::factory()->admin()->create(), $this->day(['date' => '2026-12-24', 'reason' => 'Nochebuena', 'opens_at' => '09:00', 'closes_at' => '15:00']))
            ->assertCreated()
            ->assertJsonPath('data.opens_at', '09:00')
            ->assertJsonPath('data.closes_at', '15:00');
    }

    public function test_the_date_goes_from_today_to_one_year_ahead_in_bogota(): void
    {
        // 10:00 pm of December 1 in Bogotá, already December 2 in UTC.
        $this->travelTo(Carbon::parse('2026-12-02 03:00:00', 'UTC'));
        $admin = User::factory()->admin()->create();

        foreach (['2026-11-30', '2027-12-02'] as $date) {
            $this->create($admin, $this->day(['date' => $date]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['date' => 'Elige una fecha desde hoy hasta dentro de un año.']);
        }

        $this->create($admin, $this->day(['date' => '2026-12-01', 'reason' => 'Hoy']))->assertCreated();
        $this->create($admin, $this->day(['date' => '2027-12-01', 'reason' => 'En un año']))->assertCreated();

        $this->create($admin, $this->day(['date' => '']))->assertJsonValidationErrors(['date' => 'Elige la fecha.']);
        foreach (['25/12/2026', '2026-02-30', '2026-12-25 10:00'] as $date) {
            $this->create($admin, $this->day(['date' => $date]))->assertJsonValidationErrors(['date' => 'Elige una fecha válida.']);
        }
    }

    public function test_the_reason_is_required_and_short(): void
    {
        $admin = User::factory()->admin()->create();

        $this->create($admin, $this->day(['reason' => '   ']))->assertJsonValidationErrors(['reason' => 'Escribe el motivo.']);
        $this->create($admin, $this->day(['reason' => str_repeat('ñ', 101)]))->assertJsonValidationErrors(['reason' => 'El motivo puede tener hasta 100 caracteres.']);
        $this->create($admin, $this->day(['reason' => str_repeat('ñ', 100)]))->assertCreated();
    }

    public function test_the_hours_are_both_or_none_and_from_the_list(): void
    {
        $admin = User::factory()->admin()->create();

        $this->create($admin, $this->day(['opens_at' => '09:00']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Elige la hora de apertura y la de cierre, o márcalo como cerrado.')
            ->assertJsonValidationErrors(['closes_at']);

        $this->create($admin, $this->day(['opens_at' => '15:00', 'closes_at' => '09:00']))
            ->assertJsonValidationErrors(['closes_at' => 'La hora de cierre debe ser después de la de apertura.']);

        $this->create($admin, $this->day(['opens_at' => '09:15', 'closes_at' => '15:00']))
            ->assertJsonValidationErrors(['opens_at' => 'Elige una hora de la lista: cada 30 minutos, de 6:00 am a 10:00 pm.']);

        $this->create($admin, ['date' => '2026-12-25', 'reason' => 'Navidad'])
            ->assertJsonValidationErrors(['opens_at' => 'Falta la hora de apertura.', 'closes_at' => 'Falta la hora de cierre.']);

        $this->assertDatabaseCount('business_special_dates', 0);
    }

    public function test_two_special_dates_cannot_share_a_date(): void
    {
        $this->mark('2026-12-25');

        $this->create(User::factory()->admin()->create(), $this->day(['reason' => 'Otra vez']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ya hay un día especial el 25 de diciembre.')
            ->assertJsonValidationErrors(['date']);

        $this->assertDatabaseCount('business_special_dates', 1);
    }

    public function test_admin_changes_a_special_date(): void
    {
        $navidad = $this->mark('2026-12-25');
        $sofia = User::factory()->admin()->create();
        $this->travel(1)->minutes();

        $this->change($sofia, $navidad, $this->day(['reason' => 'Navidad: medio día', 'opens_at' => '09:00', 'closes_at' => '13:00']))
            ->assertOk()
            ->assertJsonPath('message', 'Día especial guardado.')
            ->assertJsonPath('data.id', $navidad->id)
            ->assertJsonPath('data.opens_at', '09:00');

        $this->assertDatabaseHas('business_special_dates', ['id' => $navidad->id, 'reason' => 'Navidad: medio día', 'updated_by' => $sofia->id]);
    }

    public function test_a_screen_loaded_before_another_change_gets_a_conflict(): void
    {
        $navidad = $this->mark('2026-12-25');
        $anasVersion = $navidad->updated_at->toISOString();
        $this->travel(1)->minutes();

        $this->change(User::factory()->admin()->create(), $navidad, $this->day(['opens_at' => '09:00', 'closes_at' => '13:00']), $anasVersion)->assertOk();
        $this->travel(1)->minutes();

        $this->change(User::factory()->admin()->create(), $navidad, $this->day(['reason' => 'Cerrado por Navidad']), $anasVersion)
            ->assertConflict()
            ->assertJsonPath('message', 'Otra persona cambió este día especial mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.');

        $this->assertDatabaseHas('business_special_dates', ['id' => $navidad->id, 'reason' => 'Navidad', 'opens_at' => '09:00']);
    }

    public function test_a_change_cannot_move_onto_another_special_date(): void
    {
        $this->mark('2026-12-25');
        $nochebuena = $this->mark('2026-12-24', 'Nochebuena');

        $this->change(User::factory()->admin()->create(), $nochebuena, $this->day(['reason' => 'Nochebuena']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ya hay un día especial el 25 de diciembre.');

        $this->assertDatabaseHas('business_special_dates', ['id' => $nochebuena->id, 'date' => '2026-12-24']);
    }

    public function test_a_change_needs_the_version(): void
    {
        $navidad = $this->mark('2026-12-25');

        $this->actingAs(User::factory()->admin()->create())
            ->putJson("/api/admin/business/special-dates/{$navidad->id}", $this->day())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Recarga la página para ver el día especial actual.');
    }

    public function test_admin_removes_a_special_date(): void
    {
        $navidad = $this->mark('2026-12-25');

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("/api/admin/business/special-dates/{$navidad->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Día especial quitado.')
            ->assertJsonMissingPath('data');

        $this->assertModelMissing($navidad);
    }

    public function test_a_day_that_passed_is_only_kept_to_look_at(): void
    {
        $admin = User::factory()->admin()->create();
        $pasado = $this->mark('2026-11-30', 'Pasado');

        $this->change($admin, $pasado, $this->day(['date' => '2026-12-26']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Este día ya pasó y no se puede cambiar.');
        $this->actingAs($admin)->deleteJson("/api/admin/business/special-dates/{$pasado->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Este día ya pasó y no se puede quitar.');

        $this->assertDatabaseHas('business_special_dates', ['id' => $pasado->id, 'date' => '2026-11-30']);

        $hoy = $this->mark('2026-12-01', 'Cierre temprano', '09:00', '15:00');
        $this->change($admin, $hoy, $this->day(['date' => '2026-12-01', 'reason' => 'Cierre temprano', 'opens_at' => '09:00', 'closes_at' => '13:00']))->assertOk();
        $this->actingAs($admin)->deleteJson("/api/admin/business/special-dates/{$hoy->id}")->assertOk();
    }

    public function test_a_special_date_that_no_longer_exists(): void
    {
        $admin = User::factory()->admin()->create();
        $navidad = $this->mark('2026-12-25');
        $navidad->delete();

        $this->actingAs($admin)->deleteJson("/api/admin/business/special-dates/{$navidad->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Ese día especial ya no existe.');
        $this->change($admin, $navidad, $this->day(), now()->toISOString())
            ->assertNotFound()
            ->assertJsonPath('message', 'Ese día especial ya no existe.');
        $this->actingAs($admin)->deleteJson('/api/admin/business/special-dates/'.Str::uuid7())->assertNotFound();
        $this->actingAs($admin)->deleteJson('/api/admin/business/special-dates/abc')->assertNotFound();
    }

    public function test_the_public_sees_a_new_special_date_of_the_coming_month(): void
    {
        $admin = User::factory()->admin()->create();
        $this->create($admin, $this->day())->assertCreated();
        $this->create($admin, $this->day(['date' => '2027-02-14', 'reason' => 'Lejano']))->assertCreated();

        $this->getJson('/api/business')
            ->assertOk()
            ->assertJsonPath('data.special_dates.0.reason', 'Navidad')
            ->assertJsonCount(1, 'data.special_dates');
    }

    public function test_only_admins_manage_special_dates(): void
    {
        $navidad = $this->mark('2026-12-25');

        $this->postJson('/api/admin/business/special-dates', $this->day(['date' => '2026-12-31']))->assertUnauthorized();

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->create($user, $this->day(['date' => '2026-12-31']))->assertForbidden();
            $this->change($user, $navidad, $this->day(['reason' => 'Otro']))->assertForbidden();
            $this->actingAs($user)->deleteJson("/api/admin/business/special-dates/{$navidad->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('business_special_dates', 1);
        $this->assertDatabaseHas('business_special_dates', ['id' => $navidad->id, 'reason' => 'Navidad']);
    }
}
