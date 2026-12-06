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

    'psgc' => [
        'base_url' => env('PSGC_BASE_URL', 'https://psgc.cloud/api'),
        'province_code' => env('PSGC_PROVINCE_CODE', '0201500000'),
        'timeout' => (int) env('PSGC_TIMEOUT', 15),
    ],

    'open_meteo' => [
        'current_url' => env('OPEN_METEO_CURRENT_URL', 'https://api.open-meteo.com/v1/forecast'),
        'geocoding_url' => env('OPEN_METEO_GEOCODING_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'historical_url' => env('OPEN_METEO_HISTORICAL_URL', 'https://archive-api.open-meteo.com/v1/archive'),
        'timeout' => (int) env('OPEN_METEO_TIMEOUT', 15),
    ],

];
