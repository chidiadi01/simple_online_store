<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

// Controllers must check that an order belongs to the logged-in user
// (admins excepted) before returning or changing it.
route_dispatch(__DIR__ . '/controllers', [

    'POST /checkout'            => ['Checkout', 'auth'],          // cart -> pending order, in one transaction
    'GET /orders'               => ['OrderList', 'auth'],
    'GET /orders/{id}'          => ['OrderShow', 'auth'],
    'POST /orders/{id}/cancel'  => ['OrderCancel', 'auth'],
]);