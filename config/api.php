<?php

/** The developer API. The rules behind these numbers are in docs/api-spec.md. */
return [
    'max_recipients' => 1000,
    'max_keys' => 10,
    'max_endpoints' => 5, // For each account, in each mode.

    // Requests, by account: how many, in how many seconds.
    'limits' => [
        'send' => [[10, 1], [600, 60]],
        'estimate' => [[20, 1]],
        'other' => [[20, 1]],
    ],
    'bad_keys_per_minute' => 20, // From one address.

    // Live messages an account can send in the first hours after its first live key.
    'new_account' => ['messages' => 10_000, 'hours' => 24],

    // Minutes the supplier's refusal of a promo message is worth trying again.
    'retry_promotional_minutes' => 15,

    'idempotency_hours' => 24,
    'log_days' => 30,
    'log_body_days' => 7,

    'webhooks' => [
        'timeout' => 10,
        // Seconds to wait before each try.
        'schedule' => [0, 5, 300, 1800, 7200, 18000, 36000, 36000],
        'disable_after_days' => 5,
        'old_secret_hours' => 24,
    ],
];
