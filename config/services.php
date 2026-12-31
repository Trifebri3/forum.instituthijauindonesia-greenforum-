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

    'portal' => [
        'url' => rtrim(env('PORTAL_URL', 'https://program.instituthijauindonesia.or.id'), '/'),
        'api_key' => env('PORTAL_API_KEY', ''),
        'jwt_secret' => env('FORUM_JWT_SECRET', env('APP_KEY')),
        'jwt_ttl' => (int) env('FORUM_JWT_TTL', 3600),
    ],

    'in_portal' => [
        'url' => rtrim((string) env('IN_PORTAL_URL', 'https://in.instituthijauindonesia.or.id'), '/'),
        'api_key' => (string) env('IN_PORTAL_API_KEY', env('PORTAL_API_KEY', '')),
    ],

];
