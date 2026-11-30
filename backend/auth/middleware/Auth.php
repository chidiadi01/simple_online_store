<?php

class Auth
{
    private static $user = false;   // false = not looked up yet, null = not logged in

    /** The logged-in user (a users row) or null. Looks up the cookie once per request. */
    public static function user()
    {
        if (self::$user !== false) {
            return self::$user;
        }

        self::$user = null;
        $token = session_cookie_token();
        if ($token === null) {
            return null;
        }

        $stmt = db()->prepare(
            'SELECT u.*, s.id AS session_id, s.last_used_at AS session_last_used
             FROM sessions s JOIN users u ON u.id = s.user_id
             WHERE s.token_hash = ? AND s.revoked_at IS NULL AND s.expires_at > ?
             LIMIT 1'
        );
        $stmt->execute([hash('sha256', $token), now_utc()]);
        $row = $stmt->fetch();

        if (!$row || $row['status'] !== 'active') {
            return null;
        }

        // Record activity, but at most every 5 minutes to avoid a write per request
        if ($row['session_last_used'] < now_utc('-5 minutes')) {
            db()->prepare('UPDATE sessions SET last_used_at = ? WHERE id = ?')
                ->execute([now_utc(), $row['session_id']]);
        }

        self::$user = $row;
        return $row;
    }

    /** Stops the request with 401 unless someone is logged in. Returns the user. */
    public static function require()
    {
        $user = self::user();
        if (!$user) {
            json_error('Not logged in', 401);
        }
        return $user;
    }

    /** True if the logged-in user's role is allowed to do $permission (see config 'permissions'). */
    public static function can($permission)
    {
        $user = self::user();
        $allowed = config('permissions')[$permission] ?? [];   // not config("permissions.x"): the key itself contains a dot
        return $user !== null && in_array($user['role'], $allowed, true);
    }

    /** Stops the request with 401/403 unless the user may do $permission. Returns the user. */
    public static function authorize($permission)
    {
        $user = self::require();
        if (!self::can($permission)) {
            json_error('You do not have permission to do this', 403);
        }
        return $user;
    }
}