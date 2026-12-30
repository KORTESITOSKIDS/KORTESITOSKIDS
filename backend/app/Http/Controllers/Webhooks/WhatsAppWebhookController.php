<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\WhatsApp\HandleWhatsAppEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController
{
    public function verify(Request $request): Response
    {
        if (! config('services.whatsapp.pilot_enabled')) {
            return response('', 404);
        }

        $token = config('services.whatsapp.verify_token');
        if (! is_string($token) || $token === '') {
            return response('', 503);
        }

        $query = $request->query();
        $providedToken = $query['hub_verify_token'] ?? null;
        $challenge = $query['hub_challenge'] ?? null;

        if (($query['hub_mode'] ?? null) !== 'subscribe'
            || ! is_string($providedToken)
            || ! hash_equals($token, $providedToken)
            || ! is_string($challenge)
            || $challenge === '') {
            return response('', 403);
        }

        return response($challenge, 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request, HandleWhatsAppEvent $event): Response
    {
        $payload = json_decode($request->getContent(), associative: true);

        if (! is_array($payload)) {
            return response('', 422);
        }

        return response('', $event->handle($payload) ? 200 : 503);
    }
}
