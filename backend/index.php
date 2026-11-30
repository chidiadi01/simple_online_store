<?php

// Front controller: every request to the backend lands here.
//   php -S localhost:8000 backend/index.php

require_once __DIR__ . '/bootstrap.php';      // central: config, db(), json helpers, CORS, error handler
require_once __DIR__ . '/auth/bootstrap.php'; // auth: Auth class, autoloader, session helpers
require_once __DIR__ . '/router.php';

$path = api_path();

if ($path === null) {
    json_error('Not found', 404);
}

if ($path === '/health') {
    json_response(['ok' => true]);
}

// First part of the URL -> which module handles it
$modules = [
    'auth'       => 'auth',
    'products'   => 'products',     // also reviews
    'categories' => 'categories',
    'cart'       => 'cart',
    'checkout'   => 'orders',
    'orders'     => 'orders',
    'payments'   => 'payments',
    'addresses'  => 'account',
    'account'    => 'account',
    'wishlist'   => 'account',
    'admin'      => 'admin',
];

$first = explode('/', trim($path, '/'))[0];

if (!isset($modules[$first])) {
    json_error('Not found', 404);
}

require __DIR__ . '/' . $modules[$first] . '/index.php';