<?php

namespace App\Integrations\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppClient
{
    public function sendText(string $phoneNumberId, string $recipient, string $text): bool
    {
        $token = config('services.whatsapp.access_token');
        $version = config('services.whatsapp.graph_version');

        if (! is_string($token) || $token === ''
            || ! is_string($version) || ! preg_match('/\Av[0-9]+\.[0-9]+\z/', $version)) {
            Log::warning('WhatsApp pilot configuration is incomplete.');

            return false;
        }

        try {
            $response = Http::withToken($token)
                ->connectTimeout(2)
                ->timeout(5)
                ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $recipient,
                    'type' => 'text',
                    'text' => ['body' => $text],
                ]);
        } catch (ConnectionException) {
            Log::warning('WhatsApp pilot could not reach Meta.');

            return false;
        }

        if (! $response->successful() || ! is_string($response->json('messages.0.id'))) {
            Log::warning('WhatsApp pilot message was not confirmed by Meta.', ['status' => $response->status()]);

            return false;
        }

        return true;
    }
}
