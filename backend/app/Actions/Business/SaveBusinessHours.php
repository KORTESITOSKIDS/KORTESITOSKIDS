<?php

namespace App\Actions\Business;

use App\Exceptions\ApiException;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaveBusinessHours
{
    /**
     * Saves the seven days at once; a screen loaded before another change gets a 409 and nothing is saved.
     *
     * @param  array{hours: array<int, array{weekday: int, opens_at: ?string, closes_at: ?string}>, expected_updated_at: string}  $data
     */
    public function handle(User $editor, array $data): Business
    {
        return DB::transaction(function () use ($editor, $data) {
            // Locks the business, so two saves of the week go one after the other.
            $business = Business::query()->lockForUpdate()->firstOrFail();
            $current = $business->hours()->get()->max('updated_at');

            if ($current && ! $current->equalTo(Carbon::parse($data['expected_updated_at']))) {
                throw new ApiException(409, 'Otra persona cambió el horario mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.');
            }

            $now = now();
            foreach ($data['hours'] as $day) {
                $business->hours()->firstOrNew(['weekday' => $day['weekday']])->forceFill([
                    'opens_at' => $day['opens_at'],
                    'closes_at' => $day['closes_at'],
                    'updated_by' => $editor->id,
                    'updated_at' => $now,
                ])->save();
            }

            return $business->loadSchedule();
        });
    }
}
