<?php

return [
    // Balance changes made by an admin. Kept here and not in Admin Settings, so
    // someone who gets into an admin account cannot raise them.
    'admin_change' => [
        'max_kobo' => 500_000_00, // In one change.
        'daily_kobo' => 1_000_000_00, // By one admin in 24 hours, added and taken off together.
    ],
];
