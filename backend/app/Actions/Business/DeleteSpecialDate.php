<?php

namespace App\Actions\Business;

use App\Exceptions\ApiException;
use App\Models\Business;
use App\Models\BusinessSpecialDate;
use Illuminate\Support\Facades\DB;

class DeleteSpecialDate
{
    // Removes an upcoming special date; the ones that passed are kept to look at.
    public function handle(BusinessSpecialDate $specialDate): void
    {
        DB::transaction(function () use ($specialDate) {
            Business::query()->lockForUpdate()->firstOrFail();

            $current = BusinessSpecialDate::query()->find($specialDate->id)
                ?? throw new ApiException(404, 'Ese día especial ya no existe.');

            if ($current->hasPassed()) {
                throw new ApiException(422, 'Este día ya pasó y no se puede quitar.');
            }

            $current->delete();
        });
    }
}
