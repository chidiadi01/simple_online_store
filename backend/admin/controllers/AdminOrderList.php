<?php
// GET /admin/orders   ?status=   -> all orders (admins only)   (permission: admin.orders)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

Auth::authorize('admin.orders');

$where  = [];
$params = [];

if (!empty($_GET['status'])) {
    $where[]  = 'status = ?';
    $params[] = $_GET['status'];
}
$clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

$count = db()->prepare("SELECT COUNT(*) FROM orders $clause");
$count->execute($params);
$total = (int) $count->fetchColumn();

$stmt = db()->prepare(
    "SELECT * FROM orders $clause ORDER BY created_at DESC LIMIT ? OFFSET ?"
);
foreach ($params as $i => $p) {
    $stmt->bindValue($i + 1, $p);
}
$stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();

json_response([
    'orders' => $stmt->fetchAll(),
    'total'  => $total,
    'limit'  => $limit,
    'offset' => $offset,
]);
