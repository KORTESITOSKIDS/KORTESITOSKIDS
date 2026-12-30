<?php

namespace Tests\Feature\Api\Workers;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnScheduleTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const ENDPOINT_SCHEDULE = '/api/worker/schedule';

    private function withShifts(User $member, array $shifts): User
    {
        foreach ($shifts as [$weekday, $startsAt, $endsAt]) {
            $member->worker->shifts()->create(['weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
        }

        return $member;
    }

    public function test_a_worker_sees_their_week_the_business_hours_and_the_special_dates_of_the_coming_month(): void
    {
        $laura = $this->withShifts($this->hiredWorker(), [[7, '10:00', '16:00'], [1, '14:00', '19:00'], [1, '09:00', '13:00']]);
        $this->withShifts($this->hiredWorker(['name' => 'Andrés Ruiz', 'email' => 'andres@correo.com']), [[2, '09:00', '13:00']]);
        Business::current()->hours()->where('weekday', 7)->update(['opens_at' => null, 'closes_at' => null]);
        $specialDates = Business::current()->specialDates();
        $specialDates->create(['date' => '2026-12-09', 'reason' => 'Ya pasó']);
        $specialDates->create(['date' => '2026-12-24', 'reason' => 'Nochebuena', 'opens_at' => '09:00', 'closes_at' => '13:00']);
        $specialDates->create(['date' => '2026-12-25', 'reason' => 'Navidad']);
        $specialDates->create(['date' => '2027-01-11', 'reason' => 'Muy lejos']);

        $this->actingAs($laura)->getJson(self::ENDPOINT_SCHEDULE)
            ->assertOk()
            ->assertJsonPath('data.shifts', [
                ['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '13:00', 'outside_hours' => false],
                ['weekday' => 1, 'starts_at' => '14:00', 'ends_at' => '19:00', 'outside_hours' => false],
                ['weekday' => 7, 'starts_at' => '10:00', 'ends_at' => '16:00', 'outside_hours' => true],
            ])
            ->assertJsonPath('data.hours.*.weekday', [1, 2, 3, 4, 5, 6, 7])
            ->assertJsonPath('data.hours.0', ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '19:00'])
            ->assertJsonPath('data.hours.6', ['weekday' => 7, 'opens_at' => null, 'closes_at' => null])
            ->assertJsonPath('data.special_dates.*.reason', ['Nochebuena', 'Navidad'])
            ->assertJsonPath('data.special_dates.0.opens_at', '09:00')
            ->assertJsonPath('data.special_dates.1.opens_at', null);
    }

    public function test_a_worker_without_shifts_gets_an_empty_week(): void
    {
        $this->actingAs($this->hiredWorker())->getJson(self::ENDPOINT_SCHEDULE)
            ->assertOk()
            ->assertJsonPath('data.shifts', [])
            ->assertJsonPath('data.special_dates', []);
    }

    public function test_only_workers_see_their_schedule(): void
    {
        $this->getJson(self::ENDPOINT_SCHEDULE)->assertUnauthorized();
        $this->actingAs($this->admin)->getJson(self::ENDPOINT_SCHEDULE)->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson(self::ENDPOINT_SCHEDULE)->assertForbidden();
    }
}
