<?php

namespace App\Actions\WhatsApp;

use App\Enums\WhatsAppMessageAuthor;
use App\Enums\WhatsAppReplyStatus;
use App\Models\WhatsAppMessage;

class ChatHistory
{
    public const LIMIT = 6;

    public const MINUTES = 30;

    private const MESSAGE_LIMIT = 1000;

    /** @return list<string> */
    public function before(WhatsAppMessage $source): array
    {
        return WhatsAppMessage::query()
            ->where('conversation_id', $source->conversation_id)
            ->whereKeyNot($source->getKey())
            ->whereBetween('created_at', [$source->created_at->copy()->subMinutes(self::MINUTES), $source->created_at])
            ->whereNotNull('body')
            ->where(fn ($query) => $query->where('author_type', '!=', WhatsAppMessageAuthor::Bot->value)
                ->orWhereIn('reply_status', [WhatsAppReplyStatus::Sent->value, WhatsAppReplyStatus::DeliveryUnknown->value]))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'author_type', 'body', 'reply_to_message_id', 'created_at'])
            ->sort(fn (WhatsAppMessage $a, WhatsAppMessage $b): int => match (true) {
                $a->reply_to_message_id === $b->id => 1,
                $b->reply_to_message_id === $a->id => -1,
                default => [$a->created_at, $a->id] <=> [$b->created_at, $b->id],
            })
            ->map(fn (WhatsAppMessage $message): string => match ($message->author_type) {
                WhatsAppMessageAuthor::Customer => 'Cliente',
                WhatsAppMessageAuthor::Bot => 'Asistente',
                WhatsAppMessageAuthor::Staff => 'Equipo',
            }.': '.mb_substr($message->body, 0, self::MESSAGE_LIMIT))
            ->values()
            ->all();
    }
}
