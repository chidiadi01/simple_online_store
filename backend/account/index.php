<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

route_dispatch(__DIR__ . '/controllers', [

    'PATCH /account/profile'      => ['ProfileUpdate', 'auth'],

    'GET /addresses'              => ['AddressList', 'auth'],
    'POST /addresses'             => ['AddressCreate', 'auth'],
    'PATCH /addresses/{id}'       => ['AddressUpdate', 'auth'],
    'DELETE /addresses/{id}'      => ['AddressDelete', 'auth'],

    'GET /wishlist'               => ['WishlistList', 'auth'],
    'POST /wishlist'              => ['WishlistAdd', 'auth'],           // { productId }
    'DELETE /wishlist/{productId}' => ['WishlistRemove', 'auth'],
]);