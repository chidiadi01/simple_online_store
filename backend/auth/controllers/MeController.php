<?php

// GET /api/auth/me  -> the logged-in user, or 401

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$stmt = db()->prepare('SELECT provider, provider_email, created_at FROM auth_identities WHERE user_id = ?');
$stmt->execute([$user['id']]);

json_response([
    'user' => user_public($user) + [
        'hasPassword' => $user['password_hash'] !== null,
        'providers'   => $stmt->fetchAll(),
    ],
]);