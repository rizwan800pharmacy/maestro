<?php

return [
    'rental_demo' => env('RENTAL_DEMO_MODE', false),
    'rental_document_collection' => env('MAESTRO_DOCUMENT_COLLECTION', false),

    'logisti' => [
        'identity_url' => env('LOGISTI_IDENTITY_URL', 'http://api:8000'),
        'integration_token' => env('SUPPORT_INTEGRATION_TOKEN'),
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

    'resend' => [
        'key' => env('RESEND_KEY'),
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


    'whatsapp' => [
        'access_token'     => env('WA_ACCESS_TOKEN'),
        'phone_number_id'  => env('WA_PHONE_NUMBER_ID'),
        'app_secret'       => env('WA_APP_SECRET'),
        'verify_token'     => env('WA_VERIFY_TOKEN'),
            //'phone_number_id' => "626823307188524",
        'business_account_id' => env('WA_BUSINESS_ACCOUNT_ID'), //"837466592119014",
        'app_id'            => env('WA_APP_ID'),

    ],

];
