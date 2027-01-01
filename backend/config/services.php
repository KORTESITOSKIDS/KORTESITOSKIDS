<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'whatsapp_pilot_enabled' => env('WHATSAPP_AI_ENABLED', false),
        'monthly_budget_usd' => env('AI_MONTHLY_BUDGET_USD', '5'),
        'budget_message' => env('WHATSAPP_AI_BUDGET_MESSAGE') ?: 'El asistente automático no está disponible por el momento. Puedes consultar los servicios en kortesitoskids.com.',
    ],

    'whatsapp' => [
        'pilot_enabled' => env('WHATSAPP_PILOT_ENABLED', false),
        'test_recipients' => array_values(array_filter(
            array_map('trim', explode(',', (string) env('WHATSAPP_TEST_RECIPIENT', ''))),
            fn (string $number): bool => $number !== '',
        )),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v25.0'),
        'resume_message' => env('WHATSAPP_RESUME_MESSAGE'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Google reviews (RQ-19): the server's own daily cap, under the one set in Google Cloud.
    'google_places' => [
        'key' => env('GOOGLE_PLACES_API_KEY'),
        'daily_limit' => (int) env('GOOGLE_PLACES_DAILY_LIMIT', 30),
    ],

];
