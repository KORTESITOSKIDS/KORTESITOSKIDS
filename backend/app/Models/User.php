<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'phone_country_id', 'phone', 'gender', 'avatar'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected $attributes = [
        'role' => 'client',
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'gender' => Gender::class,
            'active' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    // Google photos are saved as full links; the photos we keep in R2, as paths.
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null || str_contains($value, '://')
            ? $value
            : Storage::disk('s3')->url($value));
    }

    public function storedAvatarPath(): ?string
    {
        $value = $this->attributes['avatar'] ?? null;

        return $value === null || str_contains($value, '://') ? null : $value;
    }

    public function phoneCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'phone_country_id');
    }

    public function emailVerificationCodes(): HasMany
    {
        return $this->hasMany(EmailVerificationCode::class);
    }

    public function staffInvitation(): HasOne
    {
        return $this->hasOne(StaffInvitation::class);
    }

    public function worker(): HasOne
    {
        return $this->hasOne(Worker::class);
    }

    public function latestVerificationCode(): ?EmailVerificationCode
    {
        return $this->emailVerificationCodes()->orderByDesc('created_at')->orderByDesc('id')->first();
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    // An unverified client account does not count: its email can be registered again.
    public function isRegistered(): bool
    {
        return $this->hasVerifiedEmail() || $this->role !== Role::Client;
    }

    // Staff accounts, plus clients waiting to accept an invitation.
    #[Scope]
    protected function team(Builder $query): void
    {
        $query->where(fn (Builder $team) => $team
            ->whereIn('role', [Role::Admin->value, Role::Worker->value])
            ->orWhereHas('staffInvitation', fn (Builder $invitation) => $invitation->whereNull('accepted_at')));
    }

    public function pendingInvitation(): ?StaffInvitation
    {
        return $this->staffInvitation?->isPending() ? $this->staffInvitation : null;
    }

    public function teamStatus(): string
    {
        if ($invitation = $this->pendingInvitation()) {
            return $invitation->isExpired() ? 'expired' : 'pending';
        }

        return $this->active ? 'active' : 'inactive';
    }
}
