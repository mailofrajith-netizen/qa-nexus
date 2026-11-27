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

    // Simulated payment gateway (QA Nexus sandbox — no real money moves outside the app).
    'payment_simulator' => [
        'delay_ms' => (int) env('PAYMENT_DELAY_MS', 1500),
    ],

    // Async statement export: an export stays "processing" this many seconds (practice polling & waits).
    'statement_export' => [
        'processing_seconds' => (int) env('STATEMENT_EXPORT_SECONDS', 8),
        'max_in_progress' => 3,
    ],

    // Automation support API (/api/v1/testing/*) and the X-Simulate-Delay header.
    // Off unless TESTING_API_ENABLED=true AND the caller sends "X-Testing-Key: <TESTING_API_KEY>".
    'testing_api' => [
        'enabled' => (bool) env('TESTING_API_ENABLED', false),
        'key' => env('TESTING_API_KEY'),
        'allow_reset' => (bool) env('TESTING_API_ALLOW_RESET', false),
        'max_delay_ms' => 15000,
        'email_domain' => 'autotest.qanexus.test',
    ],

];
