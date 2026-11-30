<?php
// DELETE /api/cart   -> remove every item from the logged-in user's cart   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

db()->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$user['id']]);

json_response(['ok' => true]);
