<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['role', 'code_hash', 'expires_at', 'last_sent_at', 'invited_by'])]
#[Hidden(['code_hash'])]
class StaffInvitation extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null;
    }

    public function isExpired(): bool
    {
        return $this->isPending() && $this->expires_at->isPast();
    }

    // A client keeps its account until it accepts; any other account was made by the invitation.
    public function isClientAccount(): bool
    {
        return $this->user->role === Role::Client;
    }

    public function needsPassword(): bool
    {
        return ! $this->isClientAccount() || $this->user->password === null;
    }

    public function needsPhone(): bool
    {
        return ! $this->isClientAccount() || $this->user->phone === null;
    }
}
