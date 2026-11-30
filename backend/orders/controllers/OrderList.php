<?php
// GET /api/orders   -> the logged-in user's orders   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$stmt = db()->prepare(
    'SELECT * FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $user['id']);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();

$count = db()->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$count->execute([$user['id']]);

json_response([
    'orders' => $stmt->fetchAll(),
    'total'  => (int) $count->fetchColumn(),
    'limit'  => $limit,
    'offset' => $offset,
]);
