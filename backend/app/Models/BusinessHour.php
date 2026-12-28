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

    public function opensAt(): ?string
    {
        return $this->opens_at ? substr($this->opens_at, 0, 5) : null;
    }

    public function closesAt(): ?string
    {
        return $this->closes_at ? substr($this->closes_at, 0, 5) : null;
    }

    // Whether a shift fits this day: the business is open and the shift starts and ends inside its hours.
    public function covers(string $startsAt, string $endsAt): bool
    {
        return $this->opensAt() !== null
            && substr($startsAt, 0, 5) >= $this->opensAt()
            && substr($endsAt, 0, 5) <= $this->closesAt();
    }
}
