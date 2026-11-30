<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

route_dispatch(__DIR__ . '/controllers', [

    'GET /admin/orders'                  => ['AdminOrderList', 'admin.orders'],      // ?status=
    'PATCH /admin/orders/{id}'           => ['AdminOrderUpdate', 'admin.orders'],    // paid, shipped, delivered...
    'POST /admin/orders/{id}/refund'     => ['AdminOrderRefund', 'payments.refund'],
    'GET /admin/stats'                   => ['AdminStats', 'admin.stats'],           // sales totals, low stock
    'PATCH /admin/products/{id}/stock'   => ['AdminStockUpdate', 'admin.stock'],
]);