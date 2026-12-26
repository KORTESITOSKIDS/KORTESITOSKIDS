<?php

namespace App\Models;

use App\Support\BusinessTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// A day the admin marks by hand; its date stays a "2026-12-25" string, a calendar day (rules.md 1.7).
#[Fillable(['date', 'opens_at', 'closes_at', 'reason'])]
class BusinessSpecialDate extends Model
{
    use HasUuids;

    // Today still counts as upcoming; from tomorrow it is only kept to look at.
    public function hasPassed(): bool
    {
        return substr($this->date, 0, 10) < BusinessTime::today()->toDateString();
    }
}
