<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

// Every cart route needs a logged-in user.
// (Guest carts would need a cart cookie and a merge-on-login step; add later if wanted.)
route_dispatch(__DIR__ . '/controllers', [

    'GET /cart'                => ['CartShow', 'auth'],          // items plus computed totals
    'DELETE /cart'             => ['CartClear', 'auth'],
    'POST /cart/items'         => ['CartItemAdd', 'auth'],       // { productId, quantity }
    'PATCH /cart/items/{id}'   => ['CartItemUpdate', 'auth'],
    'DELETE /cart/items/{id}'  => ['CartItemRemove', 'auth'],
]);