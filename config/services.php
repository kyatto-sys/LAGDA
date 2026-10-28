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

    // ZEROBOUNCE — the G-Suite mailbox checker's answer when the web host
    // forbids direct SMTP probes (its shared servers cannot open port 25).
    // ZeroBounce performs the same check on its own network over plain
    // HTTPS and reports whether the mailbox exists. A free account covers
    // the few new registrations a month; no key means the checker silently
    // falls back to asking the mail servers itself.
    'zerobounce' => [
        'key' => env('ZEROBOUNCE_API_KEY'),
    ],

    // RESEND - the sender of mail on the deployed site: registration,
    // renewal and approval notices go out through its HTTPS API, which the
    // shared host cannot block the way it blocks mail ports, and whose
    // domain-verified mail (DKIM/SPF on the sending domain) lands in the
    // inbox instead of the spam folder. The key rides services into the
    // framework's `resend` mail transport (see config/mail.php).
    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

];
