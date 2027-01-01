<?php

namespace App\Models;

use App\Enums\AppointmentAction;
use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// One saved version of a booking; the history is append-only.
#[Fillable(['appointment_id', 'version', 'action', 'status', 'worker_id', 'starts_at', 'ends_at', 'reminder_at', 'changed_by'])]
class AppointmentVersion extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('An appointment version cannot be changed.'));
        static::deleting(fn () => throw new LogicException('An appointment version cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'action' => AppointmentAction::class,
            'status' => AppointmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_at' => 'immutable_datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
