<?php

namespace App\Actions\Workers;

use App\Enums\Weekday;
use App\Exceptions\ApiException;
use App\Models\Business;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveWorkerShifts
{
    /**
     * Replaces the whole week at once, so every save gets a new version; a screen loaded before another change gets a 409.
     *
     * @param  array{shifts: array<int, array{weekday: int, starts_at: string, ends_at: string}>, expected_updated_at: ?string}  $data
     */
    public function handle(User $member, array $data, User $admin): void
    {
        DB::transaction(function () use ($member, $data, $admin) {
            // Locks the worker, so two saves of the same week go one after the other.
            $worker = Worker::query()->whereKey($member->worker->id)->lockForUpdate()->firstOrFail();
            $expected = $data['expected_updated_at'] === null ? null : Carbon::parse($data['expected_updated_at'])->toISOString();

            if ($worker->shiftsVersion() !== $expected) {
                throw new ApiException(409, "Otra persona cambió el horario de {$member->name} mientras lo tenías abierto. Revisa los cambios y vuelve a guardar.");
            }

            $this->ensureInsideBusinessHours($data['shifts']);

            $worker->shifts()->delete();
            $now = now();
            foreach ($data['shifts'] as $shift) {
                $worker->shifts()->make([
                    'weekday' => (int) $shift['weekday'],
                    'starts_at' => $shift['starts_at'],
                    'ends_at' => $shift['ends_at'],
                ])->forceFill(['updated_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now])->save();
            }
        });
    }

    // Read with a shared lock, so the business hours can't change in the middle of the save.
    private function ensureInsideBusinessHours(array $shifts): void
    {
        $hours = Business::current()->hours()->sharedLock()->get()->keyBy('weekday');
        $errors = [];

        foreach ($shifts as $index => $shift) {
            $day = $hours->get((int) $shift['weekday']);
            $name = Weekday::from((int) $shift['weekday'])->label();

            if (! $day?->opens_at) {
                $errors["shifts.{$index}.weekday"] = "Revisa el {$name}: ese día el local está cerrado.";
            } elseif ($shift['starts_at'] < substr($day->opens_at, 0, 5)) {
                $errors["shifts.{$index}.starts_at"] = "Revisa el {$name}: la franja queda fuera del horario del local.";
            } elseif ($shift['ends_at'] > substr($day->closes_at, 0, 5)) {
                $errors["shifts.{$index}.ends_at"] = "Revisa el {$name}: la franja queda fuera del horario del local.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
