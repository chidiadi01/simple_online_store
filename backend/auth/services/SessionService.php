<?php

class SessionService
{
    /** Creates a session row and sets the cookie. $method is 'password' or 'google'. */
    public static function create($userId, $method = 'password')
    {
        $token   = bin2hex(random_bytes(32));
        $expires = now_utc('+' . config('session.lifetime_days') . ' days');

        db()->prepare(
            'INSERT INTO sessions (id, user_id, token_hash, auth_method, user_agent, ip_address, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            uuid4(),
            $userId,
            hash('sha256', $token),          // only the hash is stored
            $method,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            $_SERVER['REMOTE_ADDR'] ?? null,
            $expires,
        ]);

        set_session_cookie($token, strtotime($expires . ' UTC'));
    }
}