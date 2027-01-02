<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Worker;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class HoldSlot
{
    public const SESSION_KEY = 'booking.hold_id';

    private const BOOKED = 'Esta hora ya fue reservada. Elige otra.';

    private const HELD = 'Otra persona está reservando esta hora. Elige otra.';

    // Postgres rejects two holds or appointments of one worker that overlap (appointments_no_overlap).
    private const OVERLAP = '23P01';

    public function __construct(private readonly FindDaySlots $findDaySlots) {}

    /**
     * Holds a start time for the session; its previous hold is released in the same transaction.
     * If the new time can't be held, the previous hold stays.
     */
    public function handle(Session $session, Worker $worker, Service $service, CarbonImmutable $startsAt): Appointment
    {
        try {
            $hold = DB::transaction(function () use ($session, $worker, $service, $startsAt) {
                $previous = $session->get(self::SESSION_KEY);
                $this->takeTurn($worker, $previous);

                if ($previous) {
                    Appointment::query()->whereKey($previous)->where('status', AppointmentStatus::Held)->delete();
                }
                Appointment::query()->where('worker_id', $worker->id)
                    ->where('status', AppointmentStatus::Held)
                    ->where('hold_expires_at', '<=', now())
                    ->delete();

                $this->ensureFree($worker, $service, $startsAt);

                return Appointment::query()->forceCreate([
                    'status' => AppointmentStatus::Held,
                    'worker_id' => $worker->id,
                    'service_id' => $service->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes($service->duration_min),
                    'duration_min' => $service->duration_min,
                    'hold_expires_at' => now()->addMinutes(config('booking.hold_min')),
                ]);
            });
        } catch (QueryException $error) {
            throw ($error->errorInfo[0] ?? null) === self::OVERLAP ? new ApiException(409, self::BOOKED) : $error;
        }

        $session->put(self::SESSION_KEY, $hold->id);

        return $hold;
    }

    // Holds of the same worker wait in line; locking in id order keeps two workers from deadlocking.
    private function takeTurn(Worker $worker, ?string $previous): void
    {
        $workers = collect([$worker->id, $previous ? Appointment::query()->whereKey($previous)->value('worker_id') : null]);

        Worker::query()->whereKey($workers->filter()->unique()->all())->orderBy('id')->lockForUpdate()->pluck('id');
    }

    // The time must be one the booking offers today (week, notice, shifts and hours) and still be free.
    private function ensureFree(Worker $worker, Service $service, CarbonImmutable $startsAt): void
    {
        $slot = collect($this->findDaySlots->handle($worker, $service, BusinessTime::dateOf($startsAt))['slots'])
            ->first(fn (array $slot) => $slot['starts_at']->equalTo($startsAt));

        if ($slot === null) {
            throw new ApiException(422, 'Ese horario ya no se puede reservar.');
        }
        if ($slot['state'] !== 'free') {
            throw new ApiException(409, $slot['state'] === 'booked' ? self::BOOKED : self::HELD);
        }
    }
}
