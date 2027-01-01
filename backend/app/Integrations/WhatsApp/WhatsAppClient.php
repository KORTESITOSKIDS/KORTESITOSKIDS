<?php

namespace App\Integrations\WhatsApp;

use App\Enums\WhatsAppReplyStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppClient
{
    /** @return array{WhatsAppReplyStatus, ?string} */
    public function sendText(string $phoneNumberId, string $recipient, string $text): array
    {
        return $this->send($phoneNumberId, $recipient, ['type' => 'text', 'text' => ['body' => $text]]);
    }

    /** @return array{WhatsAppReplyStatus, ?string} */
    public function sendWithButton(string $phoneNumberId, string $recipient, string $text, string $label, string $url): array
    {
        return $this->send($phoneNumberId, $recipient, [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'cta_url',
                'body' => ['text' => $text],
                'action' => ['name' => 'cta_url', 'parameters' => ['display_text' => $label, 'url' => $url]],
            ],
        ]);
    }

    /** @return array{WhatsAppReplyStatus, ?string} */
    private function send(string $phoneNumberId, string $recipient, array $content): array
    {
        $token = config('services.whatsapp.access_token');
        $version = config('services.whatsapp.graph_version');

        if (! is_string($token) || $token === ''
            || ! is_string($version) || ! preg_match('/\Av[0-9]+\.[0-9]+\z/', $version)) {
            Log::warning('WhatsApp pilot configuration is incomplete.');

            return [WhatsAppReplyStatus::Pending, null];
        }

        try {
            $response = Http::withToken($token)
                ->connectTimeout(2)
                ->timeout(5)
                ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $recipient,
                    ...$content,
                ]);
        } catch (ConnectionException) {
            Log::warning('WhatsApp pilot could not reach Meta.');

            return [WhatsAppReplyStatus::DeliveryUnknown, null];
        }

        $messageId = $response->json('messages.0.id');
        if ($response->successful() && is_string($messageId) && $messageId !== '' && strlen($messageId) <= 255) {
            return [WhatsAppReplyStatus::Sent, $messageId];
        }

        Log::warning('WhatsApp pilot message was not confirmed by Meta.', ['status' => $response->status()]);

        return match (true) {
            $response->status() === 429 => [WhatsAppReplyStatus::Pending, null],
            $response->clientError() && $response->status() !== 408 => [WhatsAppReplyStatus::Failed, null],
            default => [WhatsAppReplyStatus::DeliveryUnknown, null],
        };
    }
}
