<?php

namespace App\Actions\Booking;

use App\Models\Worker;

class LockWorkers
{
    /**
     * Takes the turn of the workers whose times change, inside the caller's transaction.
     * Changes of the same worker wait in line; locking in id order keeps two workers from deadlocking.
     */
    public function handle(?string ...$workerIds): void
    {
        $ids = collect($workerIds)->filter()->unique()->all();
        if ($ids === []) {
            return;
        }

        Worker::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
    }
}
