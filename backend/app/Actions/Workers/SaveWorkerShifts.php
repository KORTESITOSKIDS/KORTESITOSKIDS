<?php

namespace App\Actions\Workers;

use App\Enums\Weekday;
use App\Exceptions\ApiException;
use App\Models\Business;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerShift;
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

            $saved = $worker->shifts()->get()->map(fn (WorkerShift $shift) => $this->key($shift->weekday, $shift->starts_at, $shift->ends_at))->all();
            $this->ensureInsideBusinessHours($data['shifts'], $saved);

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

    // Only new or changed shifts must fit, so a day the business hours no longer cover doesn't block the others.
    // Read with a shared lock, so the business hours can't change in the middle of the save.
    private function ensureInsideBusinessHours(array $shifts, array $saved): void
    {
        $hours = Business::current()->hours()->sharedLock()->get()->keyBy('weekday');
        $errors = [];

        foreach ($shifts as $index => $shift) {
            $day = $hours->get((int) $shift['weekday']);
            $unchanged = in_array($this->key((int) $shift['weekday'], $shift['starts_at'], $shift['ends_at']), $saved, true);

            if ($unchanged || $day?->covers($shift['starts_at'], $shift['ends_at'])) {
                continue;
            }

            $name = Weekday::from((int) $shift['weekday'])->label();

            if (! $day?->opensAt()) {
                $errors["shifts.{$index}.weekday"] = "Revisa el {$name}: ese día el local está cerrado.";
            } else {
                $field = $shift['starts_at'] < $day->opensAt() ? 'starts_at' : 'ends_at';
                $errors["shifts.{$index}.{$field}"] = "Revisa el {$name}: la franja queda fuera del horario del local.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    // "6 14:00 19:00": the day and hours of a shift, to tell if it was already saved.
    private function key(int $weekday, string $startsAt, string $endsAt): string
    {
        return $weekday.' '.substr($startsAt, 0, 5).' '.substr($endsAt, 0, 5);
    }
}
