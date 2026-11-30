<?php
// PATCH /api/cart/items/{id}   { "quantity": 3 }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$cartItemId = $params['id'] ?? null;
if ($cartItemId === null) {
    json_error('Cart item not found', 404);
}

$input = json_input();
if (!isset($input['quantity'])) {
    json_error('quantity is required', 422);
}
$quantity = (int) $input['quantity'];
if ($quantity < 1) {
    json_error('Quantity must be at least 1', 422);
}

$stmt = db()->prepare(
    'SELECT ci.id, ci.product_id, ci.quantity, p.stock
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.id = ? AND ci.user_id = ? LIMIT 1'
);
$stmt->execute([$cartItemId, $user['id']]);
$row = $stmt->fetch();
if (!$row) {
    json_error('Cart item not found', 404);
}

if ((int) $row['stock'] < $quantity) {
    json_error('Not enough stock available', 409);
}

db()->prepare('UPDATE cart_items SET quantity = ?, updated_at = datetime(\'now\') WHERE id = ?')
    ->execute([$quantity, $cartItemId]);

json_response(['ok' => true]);
