<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One block of a worker's week, in Bogotá time; a day without shifts is a day off.
#[Fillable(['weekday', 'starts_at', 'ends_at'])]
class WorkerShift extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    // The business hours of the same weekday; the table holds a single business.
    public function businessHour(): BelongsTo
    {
        return $this->belongsTo(BusinessHour::class, 'weekday', 'weekday');
    }

    // The business hours no longer cover it; it stays saved until an admin changes it.
    public function isOutsideHours(): bool
    {
        return ! $this->businessHour?->covers($this->starts_at, $this->ends_at);
    }
}
