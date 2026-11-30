<?php
// GET /api/cart   -> the logged-in user's cart items with computed totals   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$stmt = db()->prepare(
    'SELECT ci.id, ci.quantity, ci.created_at, ci.updated_at,
            p.id AS product_id, p.name, p.slug, p.description, p.price, p.stock, p.active,
            (ci.quantity * p.price) AS line_total
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?
     ORDER BY ci.created_at DESC'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$total = 0;
foreach ($items as $item) {
    $total += (int) $item['line_total'];
}

json_response([
    'items'  => $items,
    'total'  => $total,
    'count'  => count($items),
]);
