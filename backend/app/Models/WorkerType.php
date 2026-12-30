<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerType extends Model
{
    use HasUuids;

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }
}
