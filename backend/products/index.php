<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

route_dispatch(__DIR__ . '/controllers', [

    // Public
    'GET /products'                => 'ProductList',        // ?q= ?category= ?min_price= ?max_price= ?sort= ?page=
    'GET /products/{id}'           => 'ProductShow',
    'GET /products/{id}/reviews'   => 'ReviewList',

    // Logged in
    'POST /products/{id}/reviews'  => ['ReviewCreate', 'auth'],

    // Admin
    'POST /products'               => ['ProductCreate', 'products.create'],
    'PATCH /products/{id}'         => ['ProductUpdate', 'products.update'],
    'DELETE /products/{id}'        => ['ProductDelete', 'products.delete'],
    'POST /products/{id}/images'   => ['ProductImageUpload', 'products.update'],
]);