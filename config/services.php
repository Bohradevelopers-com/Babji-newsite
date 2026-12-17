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

    /*
    | MailerLite — set MAILERLITE_API_KEY in .env.
    | driver: "classic" = Legacy/Classic API key (api.mailerlite.com/api/v2)
    |         "modern"  = new MailerLite token (connect.mailerlite.com/api)
    | Optional group IDs send subscribers into the right audience/list.
    */
    'mailerlite' => [
        'driver' => env('MAILERLITE_DRIVER', 'classic'),
        'key' => env('MAILERLITE_API_KEY'),
        'groups' => [
            'default' => env('MAILERLITE_GROUP_DEFAULT'),
            'newsletter' => env('MAILERLITE_GROUP_NEWSLETTER'),
            'contact' => env('MAILERLITE_GROUP_CONTACT'),
            'quote' => env('MAILERLITE_GROUP_QUOTE'),
            'trade' => env('MAILERLITE_GROUP_TRADE'),
            'catalogue' => env('MAILERLITE_GROUP_CATALOGUE'),
        ],
    ],

];
