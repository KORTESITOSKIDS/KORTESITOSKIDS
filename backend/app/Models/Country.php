<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'iso_code', 'dial_code', 'min_digits', 'max_digits', 'active'])]
class Country extends Model
{
    protected function casts(): array
    {
        return [
            'min_digits' => 'integer',
            'max_digits' => 'integer',
            'active' => 'boolean',
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', true);
    }
}
