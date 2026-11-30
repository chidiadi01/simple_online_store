<?php
// DELETE /api/cart/items/{id}   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$cartItemId = $params['id'] ?? null;
if ($cartItemId === null) {
    json_error('Cart item not found', 404);
}

$stmt = db()->prepare('SELECT id FROM cart_items WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$cartItemId, $user['id']]);
if (!$stmt->fetch()) {
    json_error('Cart item not found', 404);
}

db()->prepare('DELETE FROM cart_items WHERE id = ?')->execute([$cartItemId]);

json_response(['ok' => true]);
