<?php
// DELETE /api/wishlist/{productId}   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$productId = $params['productId'] ?? null;
if ($productId === null) {
    json_error('productId is required', 422);
}

$stmt = db()->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
$stmt->execute([$user['id'], $productId]);
if (!$stmt->fetch()) {
    json_error('Item not in wishlist', 404);
}

db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')
    ->execute([$user['id'], $productId]);

json_response(['ok' => true]);
