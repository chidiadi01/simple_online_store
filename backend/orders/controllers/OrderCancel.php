<?php
// POST /api/orders/{id}/cancel   -> cancel a pending order   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
if ($order['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
    json_error('You cannot cancel this order', 403);
}
if ($order['status'] !== 'pending') {
    json_error('Only pending orders can be cancelled', 409);
}

$db = db();
$db->beginTransaction();
try {
    $db->prepare('UPDATE orders SET status = \'cancelled\', updated_at = datetime(\'now\') WHERE id = ?')
        ->execute([$orderId]);

    // Restore stock for every item.
    $stmt = $db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
    $stmt->execute([$orderId]);
    foreach ($stmt->fetchAll() as $item) {
        $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')
            ->execute([(int) $item['quantity'], $item['product_id']]);
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}

json_response(['ok' => true]);
