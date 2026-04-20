<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User Module Configuration
    |--------------------------------------------------------------------------
    */

    // Default user settings
    'default_role' => env('USER_DEFAULT_ROLE', 'cashier'),

    'password_min_length' => env('USER_PASSWORD_MIN_LENGTH', 8),

    'token_expiration_days' => env('USER_TOKEN_EXPIRATION_DAYS', 30),

    // Allowed roles
    'roles' => [
        'owner' => 'Store Owner',
        'admin' => 'Store Admin',
        'cashier' => 'Cashier',
        'viewer' => 'Viewer',
    ],

    // Avatar settings
    'avatar' => [
        'disk' => 'public',
        'path' => 'avatars',
        'max_size' => 2048, // 2MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif'],
    ],
];
