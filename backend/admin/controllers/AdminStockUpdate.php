<?php
// PATCH /admin/products/{id}/stock   { "stock": 100 }   (permission: admin.stock)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

Auth::authorize('admin.stock');

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found', 404);
}

$input = json_input();
if (!isset($input['stock'])) {
    json_error('stock is required', 422);
}
$stock = (int) $input['stock'];
if ($stock < 0) {
    json_error('stock must be zero or more', 422);
}

db()->prepare('UPDATE products SET stock = ?, updated_at = datetime(\'now\') WHERE id = ?')
    ->execute([$stock, $productId]);

$stmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
json_response(['product' => $stmt->fetch()]);
