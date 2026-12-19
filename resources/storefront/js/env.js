// Shared runtime facts for the storefront scripts.
const html = document.documentElement;

export const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
export const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
// Light effects on low-memory / low-core devices (deviceMemory is Chromium-only; undefined elsewhere).
export const lowPower = (navigator.deviceMemory !== undefined && navigator.deviceMemory < 4)
    || (navigator.hardwareConcurrency !== undefined && navigator.hardwareConcurrency < 4);

export function config() {
    const node = document.getElementById('sf-config');
    try {
        return node ? JSON.parse(node.textContent) : { currency: '৳', routes: {} };
    } catch {
        return { currency: '৳', routes: {} };
    }
}

// ---------- Bangla i18n ----------
const BN_DIGITS = '০১২৩৪৫৬৭৮৯';

/** The page locale from #sf-config ("en" | "bn"). */
export function locale() {
    return config().locale || 'en';
}

/** Display digits for the current locale: 0-9 → ০-৯ in bn. Display only (never for inputs or data-*). */
export function digits(value) {
    const s = String(value ?? '');
    return locale() === 'bn' ? s.replace(/\d/g, (d) => BN_DIGITS[d]) : s;
}

/** Bangla digits (and grouping commas) back to a plain ASCII number string, e.g. "৳১,২০০" → "1200". */
export function toAsciiDigits(value) {
    return String(value ?? '').replace(/[০-৯]/g, (d) => String(BN_DIGITS.indexOf(d)));
}

/**
 * A UI string from #sf-config.i18n (filled with __() by the storefront layout), with an English fallback.
 * Placeholders use Laravel's ":name" style: t('remove_item', 'Remove :name', { name }).
 */
export function t(key, fallback, params = {}) {
    let text = (config().i18n || {})[key] ?? fallback;
    Object.entries(params).forEach(([name, value]) => {
        text = text.split(`:${name}`).join(String(value));
    });
    return text;
}

export function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

/** Display-only money format matching money(): "৳1,200" or "৳1,200.50". Input is a decimal string. */
export function money(decimal) {
    const symbol = config().currency || '৳';
    const negative = String(decimal).trim().startsWith('-');
    const [whole, fraction = '00'] = String(decimal).replace('-', '').split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const cents = fraction.padEnd(2, '0').slice(0, 2);
    return digits((negative ? '-' : '') + symbol + grouped + (cents !== '00' ? '.' + cents : ''));
}

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/** fetch() with JSON + CSRF headers. Resolves { ok, status, data }. */
export async function request(url, { method = 'GET', body = null } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrfToken();
    let payload = body;
    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }
    const response = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
    let data = null;
    try { data = await response.json(); } catch { data = null; }
    return { ok: response.ok, status: response.status, data };
}

export function firstError(data, fallback = t('error', 'Something went wrong. Please try again.')) {
    if (data?.errors) {
        const first = Object.values(data.errors)[0];
        if (Array.isArray(first) && first.length) return first[0];
    }
    return data?.message || fallback;
}

if (reducedMotion) html.classList.add('motion-off');
if (lowPower) html.classList.add('motion-lite');
