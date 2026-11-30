<?php
// GET /api/wishlist   -> the logged-in user's wishlist   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$stmt = db()->prepare(
    'SELECT w.id, w.created_at,
            p.id AS product_id, p.name, p.slug, p.description, p.price, p.stock, p.active
     FROM wishlist w
     JOIN products p ON p.id = w.product_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC'
);
$stmt->execute([$user['id']]);

json_response(['wishlist' => $stmt->fetchAll()]);
