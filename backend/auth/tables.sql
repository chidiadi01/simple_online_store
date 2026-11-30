-- SQLite schema. Runs automatically the first time the database file is created.
-- All times are stored as UTC text: 'YYYY-MM-DD HH:MM:SS'.

CREATE TABLE IF NOT EXISTS users (
    id                    TEXT PRIMARY KEY,
    email                 TEXT NOT NULL UNIQUE COLLATE NOCASE,
    email_verified        INTEGER NOT NULL DEFAULT 0,
    email_verified_at     TEXT,
    password_hash         TEXT,                          -- NULL for Google-only accounts
    first_name            TEXT,
    last_name             TEXT,
    display_name          TEXT,
    avatar_url            TEXT,
    gender                TEXT CHECK (gender IN ('male', 'female', 'other')),
    role                  TEXT NOT NULL DEFAULT 'user'   CHECK (role IN ('user', 'admin')),
    status                TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended', 'deleted')),
    failed_login_attempts INTEGER NOT NULL DEFAULT 0,
    locked_until          TEXT,
    last_login_at         TEXT,
    password_changed_at   TEXT,
    created_at            TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at            TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at            TEXT
);

-- SQLite has no ON UPDATE CURRENT_TIMESTAMP, so a trigger keeps updated_at fresh
CREATE TRIGGER IF NOT EXISTS users_updated_at
AFTER UPDATE ON users
FOR EACH ROW WHEN NEW.updated_at = OLD.updated_at
BEGIN
    UPDATE users SET updated_at = datetime('now') WHERE id = NEW.id;
END;

CREATE TABLE IF NOT EXISTS auth_identities (
    id               TEXT PRIMARY KEY,
    user_id          TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    provider         TEXT NOT NULL,                      -- 'google'
    provider_user_id TEXT NOT NULL,                      -- Google's "sub" claim
    provider_email   TEXT,
    created_at       TEXT NOT NULL DEFAULT (datetime('now')),
    last_used_at     TEXT,
    UNIQUE (provider, provider_user_id)
);
CREATE INDEX IF NOT EXISTS identity_user_idx ON auth_identities (user_id);

CREATE TABLE IF NOT EXISTS sessions (
    id           TEXT PRIMARY KEY,
    user_id      TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash   TEXT NOT NULL UNIQUE,                   -- SHA-256 of the cookie token
    auth_method  TEXT NOT NULL DEFAULT 'password' CHECK (auth_method IN ('password', 'google')),
    user_agent   TEXT,
    ip_address   TEXT,
    expires_at   TEXT NOT NULL,
    revoked_at   TEXT,
    created_at   TEXT NOT NULL DEFAULT (datetime('now')),
    last_used_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS session_user_idx ON sessions (user_id);