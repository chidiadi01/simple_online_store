<?php
// PATCH /api/products/{id}   { "name", "slug", "categoryId", "description", "price", "stock", "active" }   (permission: products.update)

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    json_error('Method not allowed', 405);
}

Auth::authorize('products.update');

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$stmt = db()->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    json_error('Product not found', 404);
}

$input   = json_input();
$updates = [];
$params  = [];

$settable = ['name', 'slug', 'category_id', 'description', 'price', 'stock', 'active'];
foreach ($settable as $field) {
    if (!isset($input[$field])) {
        continue;
    }
    $value = $input[$field];
    if ($field === 'category_id') {
        $value = $value ?: null;
    }
    if ($field === 'price') {
        $value = (float) $value;
        if ($value < 0) {
            json_error('Price must be zero or more', 422);
        }
    }
    if ($field === 'stock') {
        $value = (int) $value;
    }
    if ($field === 'active') {
        $value = (int) $value;
    }
    $updates[] = "$field = ?";
    $params[]  = $value;
}

if (!$updates) {
    json_error('Nothing to update', 422);
}

$updates[] = 'updated_at = datetime(\'now\')';
$params[] = $productId;

try {
    db()->prepare('UPDATE products SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_error('A product with this slug already exists', 409);
    }
    throw $e;
}

$stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
json_response(['product' => $stmt->fetch()]);
