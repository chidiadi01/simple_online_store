<?php

// POST /api/auth/logout

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$token = session_cookie_token();

if ($token !== null) {
    // Revoke the session on the server so a stolen cookie stops working too
    db()->prepare('UPDATE sessions SET revoked_at = ? WHERE token_hash = ? AND revoked_at IS NULL')
        ->execute([now_utc(), hash('sha256', $token)]);
}

clear_session_cookie();

// Always succeed: logging out when already logged out is fine
json_response(['ok' => true]);