<?php

return [
    // Empty until a qualified reviewer approves an explicit policy version.
    'sharia_policy' => env('SHARIA_POLICY_VERSION'),

    'tiingo' => [
        'token' => env('TIINGO_API_TOKEN'),
        'hourly_limit' => 45,
        'daily_limit' => 900,
    ],

    'sec_user_agent' => env('SEC_USER_AGENT'),
];
