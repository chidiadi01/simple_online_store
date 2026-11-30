// ============================================================================
// config.js — shared constants for every page module
// Values are loaded from frontend/.env. This file keeps the existing static
// frontend compatible with plain Live Server/Python/VS Code web servers.

const defaults = {
    API_BASE: 'http://localhost:8080/api',
    CURRENCY: 'NGN',
    CURRENCY_LOCALE: 'en-NG',
};

async function loadEnv() {
    try {
        const response = await fetch(new URL('../../.env', import.meta.url));
        if (!response.ok) return {};

        const values = {};
        const text = await response.text();

        for (const rawLine of text.split(/\r?\n/)) {
            const line = rawLine.trim();
            if (!line || line.startsWith('#') || !line.includes('=')) continue;

            const separator = line.indexOf('=');
            const key = line.slice(0, separator).trim();
            let value = line.slice(separator + 1).trim();

            if (
                value.length >= 2 &&
                ((value.startsWith('"') && value.endsWith('"')) ||
                    (value.startsWith("'") && value.endsWith("'")))
            ) {
                value = value.slice(1, -1);
            }

            values[key] = value;
        }

        return values;
    } catch {
        return {};
    }
}

const env = await loadEnv();

export const API_BASE = env.API_BASE || defaults.API_BASE;
export const CURRENCY = env.CURRENCY || defaults.CURRENCY;
export const CURRENCY_LOCALE = env.CURRENCY_LOCALE || defaults.CURRENCY_LOCALE;
