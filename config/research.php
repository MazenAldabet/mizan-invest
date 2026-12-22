<?php

return [
    // Empty until a qualified reviewer approves an explicit policy version.
    'sharia_policy' => env('SHARIA_POLICY_VERSION'),
    'max_share_price_usd' => env('RESEARCH_MAX_SHARE_PRICE_USD', '50'),

    'tiingo' => [
        'token' => env('TIINGO_API_TOKEN'),
        'hourly_limit' => 45,
        'daily_limit' => 900,
        'monthly_symbol_limit' => 500,
        'monthly_byte_limit' => 900_000_000,
        'request_reserve_bytes' => 2_000_000,
    ],

    'sec_user_agent' => env('SEC_USER_AGENT'),
    'auto_refresh' => env('MARKET_AUTO_REFRESH', false),
    'operator_email' => env('RESEARCH_OPERATOR_EMAIL'),
    'refresh_cohort_limit' => (int) env('MARKET_REFRESH_COHORT_LIMIT', 10),
    'analytics_url' => env('ANALYTICS_URL', 'http://analytics:8001'),
    'analytics_token' => env('ANALYTICS_TOKEN'),
    'openai_key' => env('OPENAI_API_KEY'),
    'openai_model' => env('OPENAI_RECOMMENDATION_MODEL'),
];
