<?php
// DELETE /api/addresses/{id}   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$addressId = $params['id'] ?? null;
if ($addressId === null) {
    json_error('Address not found', 404);
}

$stmt = db()->prepare('SELECT id FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$addressId, $user['id']]);
if (!$stmt->fetch()) {
    json_error('Address not found', 404);
}

db()->prepare('DELETE FROM addresses WHERE id = ?')->execute([$addressId]);

json_response(['ok' => true]);
