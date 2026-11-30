<?php
// PATCH /admin/orders/{id}   { "status": "paid|shipped|delivered|cancelled|refunded" }   (permission: admin.orders)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

Auth::authorize('admin.orders');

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

$input = json_input();
$status = $input['status'] ?? null;
if ($status === null) {
    json_error('status is required', 422);
}
if (!in_array($status, ['pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded'], true)) {
    json_error('Invalid status', 422);
}

$db = db();
$db->beginTransaction();
try {
    $db->prepare('UPDATE orders SET status = ?, updated_at = datetime(\'now\') WHERE id = ?')
        ->execute([$status, $orderId]);

    // When cancelled/refunded, restore stock.
    if ($status === 'cancelled' || $status === 'refunded') {
        $items = $db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        foreach ($items->fetchAll() as $item) {
            $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')
                ->execute([(int) $item['quantity'], $item['product_id']]);
        }
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
json_response(['order' => $stmt->fetch()]);
