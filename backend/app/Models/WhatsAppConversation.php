<?php

namespace App\Models;

use App\Enums\WhatsAppConversationMode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['business_phone_number_id', 'customer_bsuid', 'customer_wa_id'])]
class WhatsAppConversation extends Model
{
    use HasUuids;

    protected $table = 'whatsapp_conversations';

    protected $attributes = [
        'mode' => WhatsAppConversationMode::Automatic->value,
        'mode_version' => 1,
    ];

    public function allowsReplyAt(?CarbonInterface $occurredAt): bool
    {
        return $this->mode === WhatsAppConversationMode::Automatic
            && ($this->last_control_event_at === null || $occurredAt?->greaterThan($this->last_control_event_at));
    }

    protected function casts(): array
    {
        return [
            'mode' => WhatsAppConversationMode::class,
            'mode_version' => 'integer',
            'mode_changed_at' => 'datetime',
            'last_control_event_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WhatsAppConversation $conversation): void {
            $conversation->mode_changed_at ??= $conversation->freshTimestamp();
        });
    }
}
