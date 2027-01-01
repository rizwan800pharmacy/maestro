<?php

return [
    'maestro_firebase' => ['credentials' => env('MAESTRO_FIREBASE_CREDENTIALS', storage_path('app/private/maestro-firebase.json'))],

    'twilio' => [
        'sid' => env('TWILIO_ACCOUNT_SID'),
        'token' => env('TWILIO_AUTH_TOKEN'),
        'from' => env('TWILIO_FROM_NUMBER'),
    ],

    'whatsapp' => [
        'access_token' => env('WA_ACCESS_TOKEN'),
        'app_secret' => env('WA_APP_SECRET'),
        'phone_number_id' => env('WA_PHONE_NUMBER_ID'),
        'verify_token' => env('WA_VERIFY_TOKEN'),
        'business_account_id' => env('WA_BUSINESS_ACCOUNT_ID'),
    ],

    'linkedin' => ['api_version' => env('LINKEDIN_API_VERSION', '202611')],

    'support' => [
        'api_url' => env('SUPPORT_API_URL'),
        'integration_token' => env('SUPPORT_INTEGRATION_TOKEN'),
        'panel_url' => env('SUPPORT_PANEL_URL'),
    ],

    'cms_revalidation' => [
        'url' => env('CMS_REVALIDATE_URL'),
        'secret' => env('CMS_REVALIDATE_SECRET'),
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

];
