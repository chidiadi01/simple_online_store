<?php
// POST /admin/orders/{id}/refund   (permission: payments.refund)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

Auth::authorize('payments.refund');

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
if ($order['status'] !== 'paid') {
    json_error('Only paid orders can be refunded', 409);
}

$db = db();
$db->beginTransaction();
try {
    $db->prepare('UPDATE orders SET status = \'refunded\', updated_at = datetime(\'now\') WHERE id = ?')
        ->execute([$orderId]);

    $items = $db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
    $items->execute([$orderId]);
    foreach ($items->fetchAll() as $item) {
        $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')
            ->execute([(int) $item['quantity'], $item['product_id']]);
    }

    $db->prepare(
        'INSERT INTO payments (id, order_id, user_id, provider, amount, currency, status)
         VALUES (?, ?, ?, \'stripe\', ?, \'USD\', \'refunded\')'
    )->execute([
        uuid4(),
        $orderId,
        $order['user_id'],
        -(int) $order['total'],
    ]);

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}

json_response(['ok' => true]);
