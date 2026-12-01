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

    'genbi_portal' => [
        'enabled' => env('GENBI_PORTAL_ENABLED', true),
        'base_url' => env('GENBI_PORTAL_URL', 'https://genbitegal.com'),
        'articles_url' => env('GENBI_PORTAL_ARTIKEL_URL', 'https://genbitegal.com/artikel'),
        'agenda_url' => env('GENBI_PORTAL_AGENDA_URL', 'https://genbitegal.com/agenda'),
        'cache_ttl_seconds' => (int) env('GENBI_PORTAL_CACHE_TTL', 300),
    ],

];
