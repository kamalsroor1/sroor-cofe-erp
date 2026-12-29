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

    // ERP Copilot (experimental, local): internal service from the erp-copilot repo.
    'copilot' => [
        'url' => env('COPILOT_URL'),
        'key' => env('COPILOT_KEY'),
        'timeout' => (int) env('COPILOT_TIMEOUT', 60),
        // Questions per shop per business month; 0 = no cap.
        'monthly_questions' => (int) env('COPILOT_MONTHLY_QUESTIONS', 500),
        // Send customers, suppliers and staff to the AI model as aliases (CUSTOMER_12).
        'hide_names' => (bool) env('COPILOT_HIDE_NAMES', true),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'enabled' => env('TELEGRAM_NOTIFICATIONS_ENABLED', true),
        // Central scheduler jobs (backup:telegram, notify:*) are off until they are tenant-aware and backups are encrypted.
        'scheduled_jobs_enabled' => (bool) env('TELEGRAM_SCHEDULED_JOBS_ENABLED', false),
    ],

];
