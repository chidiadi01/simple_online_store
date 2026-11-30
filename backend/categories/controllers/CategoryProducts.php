<?php
// GET /api/categories/{id}/products   -> products in a category (public)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$categoryId = $params['id'] ?? null;
if ($categoryId === null) {
    json_error('Category not found', 404);
}

$stmt = db()->prepare('SELECT id, name, slug FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$categoryId]);
if (!$stmt->fetch()) {
    json_error('Category not found', 404);
}

$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$stmt = db()->prepare(
    'SELECT * FROM products
     WHERE category_id = ? AND active = 1
     ORDER BY created_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $categoryId);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();

$count = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ? AND active = 1');
$count->execute([$categoryId]);

json_response([
    'category_id' => $categoryId,
    'products'    => $stmt->fetchAll(),
    'total'       => (int) $count->fetchColumn(),
    'limit'       => $limit,
    'offset'      => $offset,
]);
