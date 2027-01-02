<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\BusinessSpecialDate;
use App\Models\Service;
use App\Models\Worker;
use App\Models\WorkerShift;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FindDaySlots
{
    /**
     * The times a worker can start a service on one day of the booking weeks, each "free", "held" or "booked".
     * A day without any says why: "closed" (with the special date's reason, if any), "day_off" or "none".
     * $ignoring is an appointment whose time stays free, like the client's own hold.
     * Without notice the times start from now, as when confirming a live hold or moving an appointment.
     *
     * @return array{date: string, reason: ?string, special_reason: ?string, slots: list<array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, state: string, hold_expires_at: ?CarbonImmutable}>}
     */
    public function handle(Worker $worker, Service $service, string $date, ?string $ignoring = null, bool $withNotice = true): array
    {
        $weekday = CarbonImmutable::parse($date)->isoWeekday();
        $special = BusinessSpecialDate::query()->whereDate('date', $date)->first();
        $hours = $special ?? BusinessHour::query()->firstWhere('weekday', $weekday);
        if (! $hours?->opens_at) {
            return $this->day($date, 'closed', $special?->reason);
        }

        $shifts = $worker->shifts->where('weekday', $weekday);
        if ($shifts->isEmpty()) {
            return $this->day($date, 'day_off');
        }

        $starts = $shifts->flatMap(fn (WorkerShift $shift) => $this->starts($date, $shift, $hours, $service->duration_min, $withNotice));
        if ($starts->isEmpty()) {
            return $this->day($date, 'none');
        }

        $taken = $this->appointments($worker, $date, $ignoring);

        return $this->day($date, slots: $starts
            ->map(fn (CarbonImmutable $start) => $this->slot($start, $start->addMinutes($service->duration_min), $taken))
            ->values()
            ->all());
    }

    // The starts inside the shift and the business hours, from now (plus the notice) until the booking weeks end.
    private function starts(string $date, WorkerShift $shift, BusinessHour|BusinessSpecialDate $hours, int $duration, bool $withNotice): Collection
    {
        $from = BusinessTime::toUtc($date, max(substr($shift->starts_at, 0, 5), substr($hours->opens_at, 0, 5)));
        $until = BusinessTime::toUtc($date, min(substr($shift->ends_at, 0, 5), substr($hours->closes_at, 0, 5)));
        $earliest = now()->addMinutes($withNotice ? config('booking.notice_min') : 0);
        $latest = BusinessTime::endOfWeek(config('booking.weeks'));

        $starts = collect();
        for ($start = $from; $start->addMinutes($duration) <= $until; $start = $start->addMinutes(config('booking.step_min'))) {
            if ($start >= $earliest && $start <= $latest) {
                $starts->push($start);
            }
        }

        return $starts;
    }

    // The worker's confirmed appointments and live holds that day; cancelled ones and expired holds free their time.
    private function appointments(Worker $worker, string $date, ?string $ignoring): Collection
    {
        return Appointment::query()
            ->where('worker_id', $worker->id)
            ->when($ignoring, fn ($query) => $query->whereKeyNot($ignoring))
            ->where(fn ($query) => $query->where('status', AppointmentStatus::Confirmed)
                ->orWhere(fn ($query) => $query->where('status', AppointmentStatus::Held)->where('hold_expires_at', '>', now())))
            ->where('starts_at', '<', BusinessTime::toUtc($date)->addDay())
            ->where('ends_at', '>', BusinessTime::toUtc($date))
            ->get(['status', 'starts_at', 'ends_at', 'hold_expires_at']);
    }

    // A booked time wins over a held one; a time under several holds frees up when the last one expires.
    private function slot(CarbonImmutable $start, CarbonImmutable $end, Collection $taken): array
    {
        $overlapping = $taken->filter(fn (Appointment $appointment) => $appointment->starts_at < $end && $appointment->ends_at > $start);
        $holds = $overlapping->where('status', AppointmentStatus::Held);
        $state = match (true) {
            $overlapping->contains('status', AppointmentStatus::Confirmed) => 'booked',
            $holds->isNotEmpty() => 'held',
            default => 'free',
        };

        return [
            'starts_at' => $start,
            'ends_at' => $end,
            'state' => $state,
            'hold_expires_at' => $state === 'held' ? $holds->max('hold_expires_at') : null,
        ];
    }

    private function day(string $date, ?string $reason = null, ?string $specialReason = null, array $slots = []): array
    {
        return ['date' => $date, 'reason' => $reason, 'special_reason' => $specialReason, 'slots' => $slots];
    }
}
