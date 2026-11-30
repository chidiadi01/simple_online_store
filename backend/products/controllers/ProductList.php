<?php
// GET /api/products   ?q= ?category= ?min_price= ?max_price= ?sort= ?page=   (public)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$where  = [];
$params = [];

if (!empty($_GET['q'])) {
    $where[]  = '(name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $_GET['q'] . '%';
    $params[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['category'])) {
    $where[]  = 'category_id = ?';
    $params[] = $_GET['category'];
}
if (isset($_GET['min_price']) && $_GET['min_price'] !== '') {
    $where[]  = 'price >= ?';
    $params[] = (float) $_GET['min_price'];
}
if (isset($_GET['max_price']) && $_GET['max_price'] !== '') {
    $where[]  = 'price <= ?';
    $params[] = (float) $_GET['max_price'];
}
$where[] = 'active = 1';
$clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sort = $_GET['sort'] ?? 'created_at';
$allowedSorts = ['name', 'price', 'created_at'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'created_at';
}
$dir = strtoupper($_GET['dir'] ?? 'DESC');
if (!in_array($dir, ['ASC', 'DESC'], true)) {
    $dir = 'DESC';
}

$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
$offset = ($page - 1) * $limit;

$count = db()->prepare("SELECT COUNT(*) FROM products $clause");
$count->execute($params);
$total = (int) $count->fetchColumn();

$stmt = db()->prepare(
    "SELECT * FROM products $clause ORDER BY $sort $dir LIMIT ? OFFSET ?"
);
foreach ($params as $i => $p) {
    $stmt->bindValue($i + 1, $p);
}
$stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();

$pages = (int) ceil($total / $limit);

json_response([
    'products' => $stmt->fetchAll(),
    'total'    => $total,
    'page'     => $page,
    'limit'    => $limit,
    'pages'    => $pages,
]);
