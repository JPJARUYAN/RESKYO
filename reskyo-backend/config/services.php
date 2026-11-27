<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    // Free Android SMS Gateway (Phase 7) - Cloud mode. Credentials are shown in
    // the SMS Gateway Android app under "Cloud Server". The gateway device must
    // be online and registered to the account.
    'sms_gateway' => [
        'enabled' => env('SMS_GATEWAY_ENABLED', false),
        'url' => env('SMS_GATEWAY_URL', 'https://api.sms-gate.app/3rdparty/v1/messages'),
        'username' => env('SMS_GATEWAY_USERNAME'),
        'password' => env('SMS_GATEWAY_PASSWORD'),
        // Shared secret appended to the inbound webhook URL (?token=...) or
        // sent as X-SMS-Gateway-Token. Empty disables the inbound endpoint.
        'inbound_token' => env('SMS_INBOUND_TOKEN'),
    ],

    // Twilio SMS (per thesis spec).
    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    // AI Initial Assessment (Chapter II 2.5.1.4). Any OpenAI-compatible
    // chat-completions endpoint works; leave the key empty to use the local
    // deterministic assessment model.
    'ai' => [
        'provider' => env('AI_PROVIDER', 'heuristic'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'endpoint' => env('AI_ENDPOINT', 'https://api.openai.com/v1/chat/completions'),
    ],

];
