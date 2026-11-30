<?php
// GET /api/addresses   -> the logged-in user's saved addresses   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$stmt = db()->prepare(
    'SELECT * FROM addresses
     WHERE user_id = ?
     ORDER BY is_default DESC, created_at DESC'
);
$stmt->execute([$user['id']]);

json_response(['addresses' => $stmt->fetchAll()]);
