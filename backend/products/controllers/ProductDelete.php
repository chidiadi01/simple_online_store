<?php
// DELETE /api/products/{id}   (permission: products.delete)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

Auth::authorize('products.delete');

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found', 404);
}

db()->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);

json_response(['ok' => true]);
