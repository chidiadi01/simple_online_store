<?php
// GET /api/products/{id}/reviews   -> reviews for a product (public)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$productId = $params['id'] ?? null;
if ($productId === null) {
    json_error('Product not found', 404);
}

$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$stmt = db()->prepare(
    'SELECT r.*, u.name AS user_name, u.email AS user_email
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ?
     ORDER BY r.created_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $productId);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();

$count = db()->prepare('SELECT COUNT(*) FROM reviews WHERE product_id = ?');
$count->execute([$productId]);

json_response([
    'product_id' => $productId,
    'reviews'    => $stmt->fetchAll(),
    'total'      => (int) $count->fetchColumn(),
    'limit'      => $limit,
    'offset'     => $offset,
]);
