<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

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
}
