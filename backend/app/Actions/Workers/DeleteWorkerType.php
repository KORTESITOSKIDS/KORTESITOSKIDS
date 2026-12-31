<?php

namespace App\Actions\Workers;

use App\Exceptions\ApiException;
use App\Models\WorkerType;
use Illuminate\Support\Facades\DB;

class DeleteWorkerType
{
    // A type in use is only turned off, so nobody loses the type they have.
    public function handle(WorkerType $type): void
    {
        DB::transaction(function () use ($type) {
            $type = WorkerType::query()->whereKey($type->id)->lockForUpdate()->firstOrFail();

            if ($type->workers()->exists()) {
                throw new ApiException(409, 'Alguien del equipo tiene este tipo. Apágalo para que no se pueda elegir.');
            }

            $type->delete();
        });
    }
}
