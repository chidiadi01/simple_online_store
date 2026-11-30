<?php
// POST /api/checkout   -> turn the logged-in user's cart into a pending order   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

// 1. Load the cart items with product stock checks.
$stmt = db()->prepare(
    'SELECT ci.id, ci.product_id, ci.quantity, p.price, p.stock, p.name
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

if (count($items) === 0) {
    json_error('Your cart is empty', 422);
}

$total = 0;
foreach ($items as $item) {
    if ((int) $item['stock'] < (int) $item['quantity']) {
        json_error('Not enough stock for "' . htmlspecialchars($item['name'], ENT_QUOTES) . '"', 409);
    }
    $total += (int) $item['price'] * (int) $item['quantity'];
}

// 2. Reserve stock and create the order in one transaction.
$db = db();
$db->beginTransaction();
try {
    $orderId = uuid4();
    $db->prepare(
        'INSERT INTO orders (id, user_id, status, total, currency)
         VALUES (?, ?, \'pending\', ?, \'USD\')'
    )->execute([$orderId, $user['id'], $total]);

    foreach ($items as $item) {
        $db->prepare(
            'INSERT INTO order_items (id, order_id, product_id, name, price, quantity)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            uuid4(),
            $orderId,
            $item['product_id'],
            $item['name'],
            (int) $item['price'],
            (int) $item['quantity'],
        ]);
        $db->prepare(
            'UPDATE products SET stock = stock - ? WHERE id = ?'
        )->execute([(int) $item['quantity'], $item['product_id']]);
    }

    // Clear the cart now that the order is placed.
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$user['id']]);

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}

json_response(['orderId' => $orderId, 'total' => $total], 201);
