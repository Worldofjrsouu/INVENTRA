<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of reverse proxy IP addresses or CIDR ranges,
    | or '*' ONLY when deployed behind a managed edge proxy (e.g., Vercel)
    | that strips untrusted client X-Forwarded-* headers.
    | Leave empty/null locally so arbitrary forwarded headers are never trusted.
    |
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    |--------------------------------------------------------------------------
    | Development-Only Account Seeding
    |--------------------------------------------------------------------------
    |
    | Used strictly in non-production environments by AdminStaffSeeder.
    | Existing accounts are never overwritten on repeated seed runs.
    | Leave blank unless intentionally seeding a local development database.
    |
    */
    'seed' => [
        'admin_name'     => env('SEED_ADMIN_NAME', 'System Admin'),
        'admin_email'    => env('SEED_ADMIN_EMAIL'),
        'admin_password' => env('SEED_ADMIN_PASSWORD'),

        'staff_name'     => env('SEED_STAFF_NAME', 'System Staff'),
        'staff_email'    => env('SEED_STAFF_EMAIL'),
        'staff_password' => env('SEED_STAFF_PASSWORD'),

        'procurement_name'     => env('SEED_PROCUREMENT_NAME', 'Procurement Officer'),
        'procurement_email'    => env('SEED_PROCUREMENT_EMAIL'),
        'procurement_password' => env('SEED_PROCUREMENT_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Expiration Monitoring Default Window
    |--------------------------------------------------------------------------
    */
    'expiration_alert_days' => (int) env('EXPIRATION_ALERT_DAYS', 60),
];
