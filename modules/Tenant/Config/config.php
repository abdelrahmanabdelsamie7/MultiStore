<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Configuration
    |--------------------------------------------------------------------------
    */

    'default_plan' => env('TENANT_DEFAULT_PLAN', 'basic'),

    'trial_days' => env('TENANT_TRIAL_DAYS', 14),

    'plans' => [
        'basic' => [
            'name' => 'Basic',
            'price' => 29.99,
            'max_stores' => 1,
            'max_users' => 5,
            'max_products' => 100,
        ],
        'pro' => [
            'name' => 'Professional',
            'price' => 99.99,
            'max_stores' => 5,
            'max_users' => 20,
            'max_products' => 1000,
        ],
        'enterprise' => [
            'name' => 'Enterprise',
            'price' => 299.99,
            'max_stores' => -1,
            'max_users' => -1,
            'max_products' => -1,
        ],
    ],

    'default_settings' => [
        'currency' => 'USD',
        'currency_symbol' => '$',
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'tax_rate' => 0,
        'tax_name' => 'VAT',
        'receipt_footer' => 'Thank you for your purchase!',
    ],
];