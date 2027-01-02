<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// A booking in its current version; a held row is the 10-minute hold while the client confirms.
// Only the client's own data is fillable; the actions set everything else with forceFill.
#[Fillable(['client_name', 'client_phone', 'client_phone_country_id', 'client_email', 'reminder_opt_in'])]
class Appointment extends Model
{
    use HasUuids;
    use MassPrunable;

    protected $attributes = [
        'reminder_opt_in' => false,
        'version' => 1,
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'duration_min' => 'integer',
            'price' => 'integer',
            'hold_expires_at' => 'immutable_datetime',
            'terms_accepted_at' => 'immutable_datetime',
            'reminder_opt_in' => 'boolean',
            'reminder_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'version' => 'integer',
        ];
    }

    // Holds that expired without being confirmed; they never have a history to keep.
    public function prunable(): Builder
    {
        return static::query()->where('status', AppointmentStatus::Held)->where('hold_expires_at', '<=', now());
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function phoneCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'client_phone_country_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AppointmentVersion::class)->orderByDesc('version');
    }
}
