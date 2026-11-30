<?php
// GET /admin/stats   -> sales totals, low stock   (permission: admin.stats)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

Auth::authorize('admin.stats');

$stmt = db()->prepare(
    "SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS total
     FROM orders
     GROUP BY status"
);
$stmt->execute();
$orderStats = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT COUNT(*) AS low_stock_count FROM products WHERE active = 1 AND stock <= 5'
);
$stmt->execute();
$lowStock = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) AS total_products FROM products WHERE active = 1');
$stmt->execute();
$totalProducts = (int) $stmt->fetchColumn();

json_response([
    'orders'         => $orderStats,
    'low_stock'      => $lowStock,
    'total_products' => $totalProducts,
]);
