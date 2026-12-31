<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use HasUuids;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workerType(): BelongsTo
    {
        return $this->belongsTo(WorkerType::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(WorkerShift::class)->orderBy('weekday')->orderBy('starts_at');
    }

    // "missing" without shifts, "outside" if the business hours no longer cover one of them, else "ok".
    public function scheduleState(): string
    {
        if ($this->shifts->isEmpty()) {
            return 'missing';
        }

        return $this->shifts->contains(fn (WorkerShift $shift) => $shift->isOutsideHours()) ? 'outside' : 'ok';
    }

    // When the week last changed; a screen sends it back so an older one can't overwrite a newer change.
    public function shiftsVersion(): ?string
    {
        return $this->shifts->max('updated_at')?->toISOString();
    }

    #[Scope]
    protected function assignable(Builder $query): void
    {
        $query->join('users', 'users.id', '=', 'workers.user_id')
            ->where('users.role', Role::Worker->value)
            ->where('users.active', true);
    }
}
