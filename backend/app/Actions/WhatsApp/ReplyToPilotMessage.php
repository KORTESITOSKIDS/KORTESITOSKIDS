<?php

namespace App\Actions\WhatsApp;

use App\Integrations\WhatsApp\WhatsAppClient;
use Illuminate\Support\Facades\Cache;

class ReplyToPilotMessage
{
    public function __construct(private WhatsAppClient $client) {}

    public function handle(array $payload): bool
    {
        if (($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return true;
        }

        $recipient = config('services.whatsapp.test_recipient');
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (! is_string($recipient) || ! preg_match('/\A[1-9][0-9]{1,14}\z/', $recipient)
            || ! is_string($phoneNumberId) || ! ctype_digit($phoneNumberId)) {
            return false;
        }

        foreach (data_get($payload, 'entry.*.changes.*', []) as $change) {
            if (data_get($change, 'field') !== 'messages'
                || data_get($change, 'value.metadata.phone_number_id') !== $phoneNumberId) {
                continue;
            }

            foreach ((array) data_get($change, 'value.messages', []) as $message) {
                $messageId = data_get($message, 'id');

                if (data_get($message, 'from') !== $recipient
                    || data_get($message, 'type') !== 'text'
                    || ! is_string($messageId) || $messageId === '') {
                    continue;
                }

                if (! $this->replyOnce($messageId, $recipient, $phoneNumberId)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function replyOnce(string $messageId, string $recipient, string $phoneNumberId): bool
    {
        $key = 'whatsapp:pilot:reply:'.hash('sha256', $messageId);

        return Cache::lock($key.':lock', 15)->get(function () use ($key, $recipient, $phoneNumberId): bool {
            if (Cache::has($key)) {
                return true;
            }

            if (! $this->client->sendText($phoneNumberId, $recipient, '¡Hola! Soy el asistente de Kortesitos Kids.')) {
                return false;
            }

            Cache::put($key, true, now()->addDays(7));

            return true;
        });
    }
}
