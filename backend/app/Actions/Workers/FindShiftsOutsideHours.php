<?php

namespace App\Actions\Workers;

use App\Models\User;
use App\Models\WorkerShift;
use Illuminate\Support\Collection;

class FindShiftsOutsideHours
{
    /**
     * The active or pending people with a shift the business hours no longer cover, by name.
     * A deactivated person isn't named: their page shows it if they come back.
     *
     * @return Collection<int, User>
     */
    public function handle(): Collection
    {
        return User::query()->team()
            ->whereHas('worker.shifts')
            ->with(['staffInvitation', 'worker.shifts.businessHour'])
            ->orderBy('name')
            ->get()
            ->filter(fn (User $member) => $member->teamStatus() !== 'inactive'
                && $member->worker->shifts->contains(fn (WorkerShift $shift) => $shift->isOutsideHours()))
            ->values();
    }
}
