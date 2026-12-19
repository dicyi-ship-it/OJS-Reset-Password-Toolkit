<?php

return [
    'ojs' => ['login_url' => env('OJS_LOGIN_URL'),
        'audit' => storage_path('app/private/audit.jsonl'),
        'managers' => array_filter(array_map('trim', explode(',', (string) env('OJS_MANAGERS')))),
        'groups' => array_filter(array_map('intval', explode(',', (string) env('OJS_MANAGER_GROUP_IDS')))),
        'journal_name' => env('OJS_JOURNAL_NAME', 'Jurnal STTI NIIT I-Tech'),
        'journal_url' => env('OJS_JOURNAL_URL', 'https://jurnal.i-tech.ac.id'),
        'email_logo_url' => env('OJS_EMAIL_LOGO_URL'),
        'ack_cc' => array_values(array_filter(array_map('trim', explode(',', (string) env('OJS_ACK_CC'))))),
        'ack_reply_to' => trim((string) env('OJS_ACK_REPLY_TO', 'info.jurnal@i-tech.ac.id')),
    ],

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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
