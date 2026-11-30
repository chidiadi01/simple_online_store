<?php
// POST /api/products   { "name", "slug", "categoryId", "description", "price", "stock" }   (permission: products.create)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

Auth::authorize('products.create');

$input     = json_input();
$name      = trim($input['name'] ?? '');
$slug      = trim($input['slug'] ?? '');
$categoryId = $input['categoryId'] ?? null;
$price     = (float) ($input['price'] ?? 0);
$stock     = (int) ($input['stock'] ?? 0);

if ($name === '' || $slug === '') {
    json_error('Name and slug are required', 422);
}
if ($price < 0) {
    json_error('Price must be zero or more', 422);
}

$id = uuid4();
try {
    db()->prepare(
        'INSERT INTO products (id, category_id, name, slug, description, price, stock)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $id,
        $categoryId ?: null,
        $name,
        $slug,
        $input['description'] ?? null,
        $price,
        $stock,
    ]);
} catch (PDOException $e) {
    $detail = $e->errorInfo[2] ?? $e->getMessage();   // SQLite's actual message
    if ($e->getCode() === '23000') {
        if (stripos($detail, 'UNIQUE') !== false && stripos($detail, 'slug') !== false) {
            json_error('A product with this slug already exists', 409);
        }
        error_log($detail);
        json_error('Could not save product: ' . $detail, 422);
    }
    throw $e;
}

$stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
json_response(['product' => $stmt->fetch()], 201);
