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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'facebook' => [
        'pixel_id' => env('FACEBOOK_PIXEL_ID'),
        'api_access_token' => env('FACEBOOK_CONVERSIONS_API_ACCESS_TOKEN'),
        'test_event_code' => env('CONVERSIONS_API_TEST_CODE'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        // Owner-only alerts (e.g. new business registered) go to this chat.
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        // Used to build the "Connect Telegram" deep link (without the @).
        'bot_username' => env('TELEGRAM_BOT_USERNAME', 'SimplexGestionBot'),
        // Secret path segment AND X-Telegram-Bot-Api-Secret-Token header of the webhook.
        // Letters, digits, _ and - only (Telegram's rule), 32+ characters recommended.
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model'   => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],
];
