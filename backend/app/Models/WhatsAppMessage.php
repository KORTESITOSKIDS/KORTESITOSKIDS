<?php

namespace App\Models;

use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'reply_to_message_id', 'author_type', 'meta_message_id', 'body', 'button_url', 'button_label',
    'is_handoff', 'mode_version', 'reply_status', 'send_started_at', 'meta_occurred_at',
])]
class WhatsAppMessage extends Model
{
    use HasUuids;

    protected $table = 'whatsapp_messages';

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsAppConversation::class);
    }

    public function replyToMessage(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    protected function casts(): array
    {
        return [
            'author_type' => WhatsAppMessageAuthor::class,
            'is_handoff' => 'boolean',
            'mode_version' => 'integer',
            'reply_status' => WhatsAppReplyStatus::class,
            'send_started_at' => 'immutable_datetime',
            'meta_occurred_at' => 'immutable_datetime',
        ];
    }
}
