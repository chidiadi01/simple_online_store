<?php
// GET /api/orders/{id}   -> one order with its items   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$orderId = $params['id'] ?? null;
if ($orderId === null) {
    json_error('Order not found', 404);
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    json_error('Order not found', 404);
}

// Users only see their own orders; admins see any.
if ($order['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
    json_error('You cannot view this order', 403);
}

$stmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY created_at ASC');
$stmt->execute([$orderId]);

json_response([
    'order' => $order,
    'items' => $stmt->fetchAll(),
]);
