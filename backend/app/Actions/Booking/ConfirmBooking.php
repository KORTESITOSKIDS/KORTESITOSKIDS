<?php

namespace App\Actions\Booking;

use App\Actions\Appointments\RecordAppointmentVersion;
use App\Enums\AppointmentAction;
use App\Enums\AppointmentStatus;
use App\Exceptions\ApiException;
use App\Http\Requests\Booking\BookingScheduleRequest;
use App\Http\Requests\Booking\BookingWorkersRequest;
use App\Models\Appointment;
use App\Models\Worker;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmBooking
{
    private const EXPIRED = 'Se acabó el tiempo para confirmar. Elige el horario otra vez.';

    public function __construct(
        private readonly LockWorkers $lockWorkers,
        private readonly FindDaySlots $findDaySlots,
        private readonly RecordAppointmentVersion $recordVersion,
        private readonly PublishSlotChange $publish,
    ) {}

    /**
     * Turns the session's live hold into a confirmed appointment, with the price and duration of this moment.
     *
     * @param  array{client_name: string, client_phone: string, client_phone_country_id: int, client_email: string}  $client
     */
    public function handle(Session $session, array $client): Appointment
    {
        $appointment = DB::transaction(function () use ($session, $client) {
            $holdId = $session->get(HoldSlot::SESSION_KEY);
            $this->lockWorkers->handle($holdId ? Appointment::query()->whereKey($holdId)->value('worker_id') : null);

            $hold = $holdId ? Appointment::query()->whereKey($holdId)
                ->where('status', AppointmentStatus::Held)
                ->where('hold_expires_at', '>', now())
                ->first() : null;
            if ($hold === null) {
                throw new ApiException(409, self::EXPIRED);
            }

            $this->ensureStillBookable($hold);

            $hold->fill($client)->forceFill([
                'status' => AppointmentStatus::Confirmed,
                'price' => $hold->service->price,
                'terms_accepted_at' => now(),
                'reminder_at' => $this->reminderAt($hold->starts_at),
                'hold_expires_at' => null,
                'confirmed_at' => now(),
            ])->save();

            $this->recordVersion->handle($hold, AppointmentAction::Confirmed);

            return $hold;
        });

        $session->forget(HoldSlot::SESSION_KEY);
        $this->publish->handle($appointment, 'booked');

        return $appointment;
    }

    // The service, the worker or the hours may have changed since the hold; the 2-hour notice was checked when holding.
    private function ensureStillBookable(Appointment $hold): void
    {
        $service = $hold->service;
        if (! $service->active) {
            throw ValidationException::withMessages(['service' => BookingWorkersRequest::SERVICE_GONE]);
        }

        $worker = Worker::query()->assignable()
            ->select('workers.*')
            ->whereKey($hold->worker_id)
            ->whereHas('services', fn (Builder $services) => $services->whereKey($service->id))
            ->first();
        if ($worker === null) {
            throw ValidationException::withMessages(['worker' => BookingScheduleRequest::WORKER_GONE]);
        }

        $slot = $service->duration_min === $hold->duration_min
            ? collect($this->findDaySlots->handle($worker, $service, BusinessTime::dateOf($hold->starts_at), $hold->id, withNotice: false)['slots'])
                ->first(fn (array $slot) => $slot['starts_at']->equalTo($hold->starts_at))
            : null;
        if ($slot === null || $slot['state'] !== 'free') {
            throw ValidationException::withMessages(['starts_at' => 'Ese horario ya no se puede reservar.']);
        }
    }

    // The reminder goes out before the start; if that moment already passed, there is none.
    private function reminderAt(CarbonImmutable $startsAt): ?CarbonImmutable
    {
        $at = $startsAt->subMinutes(config('booking.reminder_min'));

        return $at->isFuture() ? $at : null;
    }
}
