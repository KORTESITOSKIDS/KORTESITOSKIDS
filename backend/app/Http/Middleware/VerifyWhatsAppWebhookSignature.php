<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWhatsAppWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.whatsapp.pilot_enabled')) {
            return response('', 404);
        }

        $secret = config('services.whatsapp.app_secret');
        if (! is_string($secret) || $secret === '') {
            return response('', 503);
        }

        $signature = $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, $signature)) {
            return response('', 403);
        }

        return $next($request);
    }
}
