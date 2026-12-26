<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fake sending
    |--------------------------------------------------------------------------
    |
    | When true every route resolves to the fake provider, whatever is chosen
    | in the admin settings, so no message can reach a real phone. It defaults
    | to true everywhere except production.
    |
    */
    'fake' => (bool) env('SMS_FAKE', env('APP_ENV', 'production') !== 'production'),

    // Largest number of recipients sent in one provider request. Each provider
    // also has its own ceiling; SMSLive247 does not document one.
    'smslive247_batch_size' => (int) env('SMSLIVE247_BATCH_SIZE', 500),

    // Used when no key is saved in the admin settings.
    'smslive247_api_key' => env('SMSLIVE247_API_KEY'),

    // Used only by `php artisan sms:test-smslive247`.
    'smslive247_test' => [
        'sender_id' => env('SMSLIVE247_TEST_SENDER_ID'),
        'phone' => env('SMSLIVE247_TEST_PHONE'),
    ],

    // Secret path segment for KudiSMS delivery callbacks, which are unsigned.
    'kudisms_webhook_secret' => env('KUDISMS_WEBHOOK_SECRET'),

    // Times a batch the provider definitely did not accept is tried.
    'max_submit_attempts' => 5,

    // Seconds to wait before each successive delivery check. The last value
    // repeats until the tracking window closes.
    'poll_schedule' => [15, 30, 60, 120, 300, 600, 1800, 3600],

    // Hours after which undetermined deliveries are marked unconfirmed.
    'tracking_window_hours' => 72,
];
