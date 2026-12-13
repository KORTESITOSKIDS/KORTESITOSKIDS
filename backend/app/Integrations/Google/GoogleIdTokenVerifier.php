<?php

namespace App\Integrations\Google;

use Google\Auth\AccessToken;
use Illuminate\Support\Str;

class GoogleIdTokenVerifier
{
    // Null when the token is forged, expired, issued for another app or without a verified email.
    public function verify(string $credential): ?GoogleIdentity
    {
        $clientId = config('services.google.client_id');
        if (! $clientId) {
            return null;
        }

        $payload = (new AccessToken)->verify($credential, ['audience' => $clientId]);
        if (! is_array($payload) || empty($payload['sub']) || empty($payload['email'])) {
            return null;
        }
        if (! filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $email = mb_strtolower(trim($payload['email']));

        return new GoogleIdentity(
            id: (string) $payload['sub'],
            email: $email,
            name: trim((string) ($payload['name'] ?? '')) ?: Str::before($email, '@'),
            hostedDomain: $payload['hd'] ?? null,
        );
    }
}
