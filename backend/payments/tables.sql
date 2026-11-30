-- Payments schema. Runs automatically when the central database is created.

CREATE TABLE IF NOT EXISTS payments (
    id          TEXT PRIMARY KEY,
    order_id    TEXT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    user_id     TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    provider    TEXT NOT NULL,            -- 'paystack', 'stripe', ...
    provider_ref TEXT,                    -- provider's reference (Paystack reference)
    access_code  TEXT,                    -- Paystack access_code (optional)
    amount      INTEGER NOT NULL,          -- minor currency unit (kobo for NGN)
    currency    TEXT NOT NULL DEFAULT 'NGN',
    return_url  TEXT,                      -- URL to redirect back to after payment
    share_token TEXT UNIQUE,               -- shareable payment link token (public pay for someone else)
    share_created_at TEXT,                 -- when the share link was generated
    status      TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','succeeded','failed','refunded')),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS payments_order_idx ON payments(order_id);
CREATE INDEX IF NOT EXISTS payments_provider_ref_idx ON payments(provider_ref);
