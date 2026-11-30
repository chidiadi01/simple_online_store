-- Categories schema. Runs automatically when the central database is created.

CREATE TABLE IF NOT EXISTS categories (
    id          TEXT PRIMARY KEY,
    name        TEXT NOT NULL,
    slug        TEXT NOT NULL UNIQUE,
    description TEXT,
    parent_id   TEXT REFERENCES categories(id) ON DELETE SET NULL,
    gender      TEXT NOT NULL DEFAULT 'unisex' CHECK (gender IN ('male', 'female', 'unisex')),
    sort_order  INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS categories_parent_idx ON categories(parent_id);
CREATE INDEX IF NOT EXISTS categories_slug_idx ON categories(slug);
CREATE INDEX IF NOT EXISTS categories_gender_idx ON categories(gender);

-- Tracks which categories each user has viewed, for personalization.
CREATE TABLE IF NOT EXISTS category_views (
    id         TEXT PRIMARY KEY,
    user_id    TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id TEXT NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    viewed_at  TEXT NOT NULL DEFAULT (datetime('now')),
    view_count INTEGER NOT NULL DEFAULT 1,
    UNIQUE (user_id, category_id)
);
CREATE INDEX IF NOT EXISTS category_views_user_idx ON category_views(user_id);
CREATE INDEX IF NOT EXISTS category_views_category_idx ON category_views(category_id);
