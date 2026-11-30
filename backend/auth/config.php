<?php

// Auth-specific configuration overrides.
// Database connectivity is now centralized in backend/config.php and
// backend/bootstrap.php — auth no longer owns db.path.

return [

    'env' => getenv('APP_ENV') ?: 'development',   // 'development' | 'production'

    'session' => [
        'cookie_name'   => 'store_sid',
        'lifetime_days' => 30,
        'secure'        => (getenv('APP_ENV') ?: 'development') === 'production', // true needs HTTPS
        'samesite'      => getenv('SESSION_SAMESITE') ?: 'Lax',   // 'None' needed when frontend and API are on different sites (requires secure)
    ],

    'password' => [
        'min_length'   => 8,
        'max_attempts' => 5,          // failed logins before lockout
        'lock_minutes' => 15,
    ],

    // Who may do what. Add a new line per action; roles listed here are allowed.
    'permissions' => [
        'users.list'   => ['admin'],
        'users.view'   => ['admin'],     // anyone can always view themselves
        'users.update' => ['admin'],

        'products.create'   => ['admin'],
        'products.update'   => ['admin'],
        'products.delete'   => ['admin'],
        'categories.manage' => ['admin'],
        'admin.orders'      => ['admin'],
        'admin.stats'       => ['admin'],
        'admin.stock'       => ['admin'],
        'payments.refund'   => ['admin'],
    ],

    'cors' => [
        // Origins allowed to call the API with cookies (your frontend dev/prod URLs)
        'allowed_origins' => [
            'http://localhost:5173',
            'http://localhost:3000',
        ],
    ],

    'google' => [
        'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: '',
        'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
        'redirect_uri'  => getenv('GOOGLE_REDIRECT_URI') ?: 'http://localhost:8000/api/auth/google/callback',
    ],

    'frontend_url' => getenv('FRONTEND_URL') ?: 'http://localhost:5173',
];
