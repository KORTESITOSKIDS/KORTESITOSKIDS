<?php

namespace Tests\Feature\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessHour;
use App\Models\Country;
use App\Models\Service;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerType;
use App\Support\BusinessTime;

// Tests use the week of Monday 2027-01-04; the migrations open the business 9 to 19, Sunday 9 to 17.
trait BuildsBookingWeek
{
    private function at(string $date, string $time): void
    {
        $this->travelTo(BusinessTime::toUtc($date, $time));
    }

    private function worker(string $name, array $shifts = [], array $user = []): Worker
    {
        $worker = User::factory()->worker()->create(['name' => $name, ...$user])->worker()->forceCreate([
            'worker_type_id' => WorkerType::query()->where('code', 'hairdresser')->value('id'),
        ]);
        foreach ($shifts as [$weekday, $startsAt, $endsAt]) {
            $worker->shifts()->create(['weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
        }

        return $worker;
    }

    private function offers(Worker $worker, Service ...$services): void
    {
        foreach ($services as $service) {
            $worker->services()->attach($service->id, ['updated_at' => now()]);
        }
    }

    private function service(int $duration = 30): Service
    {
        return Service::query()->firstWhere('duration_min', $duration) ?? Service::query()->forceCreate([
            'name' => "Servicio de {$duration}", 'slug' => "servicio-{$duration}", 'reference' => sprintf('SRV-%08d', $duration),
            'price' => 35000, 'duration_min' => $duration,
        ]);
    }

    private function hours(int $weekday, ?string $opensAt, ?string $closesAt): void
    {
        BusinessHour::query()->where('weekday', $weekday)->update(['opens_at' => $opensAt, 'closes_at' => $closesAt]);
    }

    private function specialDate(string $date, ?string $opensAt, ?string $closesAt, string $reason): void
    {
        Business::current()->specialDates()->create(['date' => $date, 'opens_at' => $opensAt, 'closes_at' => $closesAt, 'reason' => $reason]);
    }

    // A hold expires $holdMinutes after now (negative: already expired); the others carry the client data Postgres requires.
    private function appointment(Worker $worker, AppointmentStatus $status, string $date, string $from, string $to, ?int $holdMinutes = null): Appointment
    {
        $startsAt = BusinessTime::toUtc($date, $from);
        $endsAt = BusinessTime::toUtc($date, $to);
        $duration = (int) $startsAt->diffInMinutes($endsAt);

        return Appointment::query()->forceCreate([
            'status' => $status,
            'worker_id' => $worker->id,
            'service_id' => $this->service($duration)->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'duration_min' => $duration,
            'hold_expires_at' => $holdMinutes === null ? null : now()->addMinutes($holdMinutes),
            ...$status === AppointmentStatus::Held ? [] : [
                'client_name' => 'Camila',
                'client_phone' => '3001234567',
                'client_phone_country_id' => Country::query()->where('iso_code', 'CO')->value('id'),
                'price' => 35000,
                'confirmed_at' => now(),
            ],
            ...$status === AppointmentStatus::Cancelled ? ['cancelled_at' => now()] : [],
        ]);
    }
}
