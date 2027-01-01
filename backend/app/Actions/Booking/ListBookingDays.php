<?php

namespace App\Actions\Booking;

use App\Models\Service;
use App\Models\Worker;
use App\Support\BusinessTime;
use Illuminate\Support\Arr;

class ListBookingDays
{
    public function __construct(private readonly FindDaySlots $findDaySlots) {}

    /**
     * The days left in the booking weeks for a worker and a service, each with the reason it has no times, if so.
     * Today only shows while it still has times, so on Sunday evening the list is empty.
     *
     * @return list<array{date: string, reason: ?string, special_reason: ?string}>
     */
    public function handle(Worker $worker, Service $service): array
    {
        $worker->loadMissing('shifts');
        $today = BusinessTime::today();
        $last = BusinessTime::endOfWeek(config('booking.weeks'))->toDateString();

        $days = [];
        for ($day = $today; $day->toDateString() <= $last; $day = $day->addDay()) {
            $found = $this->findDaySlots->handle($worker, $service, $day->toDateString());
            if ($found['slots'] !== [] || ! $day->equalTo($today)) {
                $days[] = Arr::except($found, 'slots');
            }
        }

        return $days;
    }
}
