<?php

// GET   /api/auth/users          list users          (permission: users.list)
// GET   /api/auth/users/{id}     one user            (users.view, or yourself)
// PATCH /api/auth/users/{id}     { "role": "admin", "status": "suspended" }   (users.update)
//
// index.php sets $userId from the URL (null for the list).

$userId = $userId ?? null;   // set by index.php; this line also stops "undefined variable" warnings
$me     = Auth::require();
$method = $_SERVER['REQUEST_METHOD'];

/* ---------- List ---------- */

if ($userId === null) {
    if ($method !== 'GET') {
        json_error('Method not allowed', 405);
    }
    Auth::authorize('users.list');

    $limit  = max(1, min(100, (int) ($_GET['limit'] ?? 25)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    $where  = [];
    $params = [];

    if (!empty($_GET['role']) && in_array($_GET['role'], ['user', 'admin'], true)) {
        $where[]  = 'role = ?';
        $params[] = $_GET['role'];
    }
    if (!empty($_GET['status']) && in_array($_GET['status'], ['active', 'suspended', 'deleted'], true)) {
        $where[]  = 'status = ?';
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['q'])) {
        $where[]  = '(email LIKE ? OR display_name LIKE ?)';
        $params[] = $params[] = '%' . $_GET['q'] . '%';
    }
    $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $count = db()->prepare("SELECT COUNT(*) FROM users $clause");
    $count->execute($params);

    $stmt = db()->prepare("SELECT * FROM users $clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);

    json_response([
        'users'  => array_map('user_public', $stmt->fetchAll()),
        'total'  => (int) $count->fetchColumn(),
        'limit'  => $limit,
        'offset' => $offset,
    ]);
}

/* ---------- One user ---------- */

$isSelf = $userId === $me['id'];

$stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$target = $stmt->fetch();

if ($method === 'GET') {
    if (!$isSelf) {
        Auth::authorize('users.view');
    }
    if (!$target) {
        json_error('User not found', 404);
    }
    json_response(['user' => user_public($target)]);
}

if ($method === 'PATCH') {
    Auth::authorize('users.update');

    if (!$target) {
        json_error('User not found', 404);
    }
    if ($isSelf) {
        // Stops the last admin from demoting or suspending themselves and locking everyone out
        json_error('You cannot change your own role or status', 403);
    }

    $input   = json_input();
    $updates = [];
    $params  = [];

    if (isset($input['role'])) {
        if (!in_array($input['role'], ['user', 'admin'], true)) {
            json_error('Role must be "user" or "admin"', 422);
        }
        $updates[] = 'role = ?';
        $params[]  = $input['role'];
    }
    if (isset($input['status'])) {
        if (!in_array($input['status'], ['active', 'suspended'], true)) {
            json_error('Status must be "active" or "suspended"', 422);
        }
        $updates[] = 'status = ?';
        $params[]  = $input['status'];
    }
    if (!$updates) {
        json_error('Nothing to update', 422);
    }

    $params[] = $userId;
    db()->prepare('UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);

    // A suspended user must be kicked out immediately
    if (($input['status'] ?? '') === 'suspended') {
        db()->prepare('UPDATE sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL')
            ->execute([now_utc(), $userId]);
    }

    $stmt->execute([$userId]);
    json_response(['user' => user_public($stmt->fetch())]);
}

json_error('Method not allowed', 405);