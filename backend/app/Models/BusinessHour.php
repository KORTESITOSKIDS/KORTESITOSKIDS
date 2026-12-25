<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// One day of the business week; without hours the business is closed that day.
#[Fillable(['weekday', 'opens_at', 'closes_at'])]
class BusinessHour extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }
}
