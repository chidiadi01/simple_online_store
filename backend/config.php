<?php

// Central configuration for the whole store.
// Values can be overridden with environment variables in production.
// Never commit real secrets: set GOOGLE_CLIENT_SECRET etc. on the server.

return [

    'env' => getenv('APP_ENV') ?: 'development',   // 'development' | 'production'

    'db' => [
        // Central database for every module, lives at backend/app.sqlite.
        // Override with DB_PATH in production; keep it outside the web root.
        'path' => getenv('DB_PATH') ?: __DIR__ . '/app.sqlite',
    ],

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
        // Origins allowed to call the API with cookies.
        // -------------------------------------------------------
        // THE SINGLE PLACE TO CHANGE CORS ORIGINS IS .env:
        //   CORS_ALLOWED_ORIGINS=http://origin1,http://origin2
        // -------------------------------------------------------
        // config.php reads that variable; bootstrap.php enforces it.
        // Add any new frontend origin to .env — no PHP edit needed.
        'allowed_origins' => array_filter(
            array_map('trim',
                explode(',', getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:5173,http://localhost:3000,http://127.0.0.1:5500,http://localhost:5500')
            ),
            fn ($o) => $o !== ''
        ),
    ],

    'google' => [
        'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: '',
        'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
        'redirect_uri'  => getenv('GOOGLE_REDIRECT_URI') ?: 'http://localhost:8000/api/auth/google/callback',
    ],

    'frontend_url' => getenv('FRONTEND_URL') ?: 'http://localhost:5173',

    'paystack' => [
        'secret_key' => getenv('PAYSTACK_SECRET_KEY') ?: '',
        'public_key' => getenv('PAYSTACK_PUBLIC_KEY') ?: '',
        // NGN = kobo, GHS = pesewas, ZAR/USD = cents. Default NGN.
        'currency'   => getenv('PAYSTACK_CURRENCY') ?: 'NGN',
    ],
];
