<?php

namespace App\Actions\Business;

use App\Exceptions\ApiException;
use App\Models\Business;
use App\Models\BusinessSpecialDate;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSpecialDate
{
    /**
     * Marks a new special date, or changes one; a screen loaded before another change gets a 409.
     *
     * @param  array{date: string, reason: string, opens_at: ?string, closes_at: ?string, expected_updated_at?: string}  $data
     */
    public function handle(User $editor, array $data, ?BusinessSpecialDate $specialDate = null): BusinessSpecialDate
    {
        return DB::transaction(function () use ($editor, $data, $specialDate) {
            // Locks the business, so two saves of the same date go one after the other.
            $business = Business::query()->lockForUpdate()->firstOrFail();

            if ($specialDate) {
                $specialDate = $this->current($specialDate, $data['expected_updated_at']);
            }

            $taken = $business->specialDates()
                ->where('date', $data['date'])
                ->when($specialDate, fn ($query) => $query->whereKeyNot($specialDate->id))
                ->exists();

            if ($taken) {
                $day = Carbon::parse($data['date'])->translatedFormat('j \d\e F');
                throw ValidationException::withMessages(['date' => "Ya hay un día especial el {$day}."]);
            }

            $specialDate ??= $business->specialDates()->make();
            $specialDate->forceFill([
                ...Arr::only($data, ['date', 'reason', 'opens_at', 'closes_at']),
                'updated_by' => $editor->id,
            ])->save();

            return $specialDate;
        });
    }

    // Read again under the lock: the one in the route may be older than the last save.
    private function current(BusinessSpecialDate $specialDate, string $expectedUpdatedAt): BusinessSpecialDate
    {
        $current = BusinessSpecialDate::query()->find($specialDate->id)
            ?? throw new ApiException(404, 'Ese día especial ya no existe.');

        if ($current->hasPassed()) {
            throw new ApiException(422, 'Este día ya pasó y no se puede cambiar.');
        }

        if (! $current->updated_at->equalTo(Carbon::parse($expectedUpdatedAt))) {
            throw new ApiException(409, 'Otra persona cambió este día especial mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.');
        }

        return $current;
    }
}
