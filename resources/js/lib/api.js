/**
 * resources/js/lib/api.js
 * Helper fetch untuk SPA statis: CSRF dari meta tag, retry 419, kirim form/JSON ke backend Laravel, dan normalisasi error.
 */
/** Baca token CSRF aktif dari meta tag halaman. */
export const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

/** Perbarui token CSRF di meta tag setelah refresh. */
const setCsrfToken = (token) => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && token) meta.setAttribute('content', token);
};

let csrfRefresh = null;

/** Ambil token baru untuk sesi yang masih hidup (mis. setelah login/sesi kedaluwarsa). */
export async function refreshCsrfToken() {
    if (!csrfRefresh) {
        csrfRefresh = fetch('/csrf-token', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        })
            .then(async (response) => {
                const body = await response.json().catch(() => ({}));
                if (body?.token) {
                    setCsrfToken(body.token);
                    return body.token;
                }
                return csrfToken();
            })
            .catch(() => csrfToken())
            .finally(() => { csrfRefresh = null; });
    }

    return csrfRefresh;
}

/** Kirim request; kalau token CSRF basi (419) ambil token baru lalu coba sekali lagi. */
async function fetchWithCsrf(url, options = {}) {
    const baseHeaders = options.headers || {};
    const send = (token) => fetch(url, {
        ...options,
        headers: { ...baseHeaders, 'X-CSRF-TOKEN': token },
    });

    let response = await send(csrfToken());

    if (response.status === 419) {
        const token = await refreshCsrfToken();
        response = await send(token);
    }

    return response;
}

/** True ketika SPA dilayani Laravel (ada meta CSRF), bukan static hosting murni. */
export const isServerMode = () => typeof document !== 'undefined' && Boolean(csrfToken());

/** Ubah objek (termasuk nested/File) menjadi FormData yang dipahami Laravel. */
export function toFormData(data, form = new FormData(), prefix = '') {
    Object.entries(data || {}).forEach(([key, value]) => {
        const name = prefix ? `${prefix}[${key}]` : key;

        if (value === undefined || value === null) return;
        if (typeof value === 'boolean') { form.append(name, value ? '1' : '0'); return; }
        if (value instanceof File) { form.append(name, value); return; }
        if (Array.isArray(value)) { value.forEach((item, index) => toFormData({ [index]: item }, form, name)); return; }
        if (typeof value === 'object') { toFormData(value, form, name); return; }

        form.append(name, String(value));
    });

    return form;
}

/**
 * Kirim form ke Laravel. Redirect sukses diikuti fetch sehingga kita bisa
 * membaca halaman tujuan, error validasi 422 tetap dikembalikan sebagai JSON.
 */
export async function submitForm(url, data, method = 'POST') {
    const response = await fetchWithCsrf(url, {
        method,
        credentials: 'same-origin',
        headers: jsonHeaders(),
        body: toFormData(data),
    });

    const contentType = response.headers.get('content-type') || '';
    const body = contentType.includes('application/json') ? await response.json().catch(() => ({})) : {};

    return { response, body, ok: response.ok, status: response.status };
}

/** Susun header request JSON standar (Accept, X-Requested-With, CSRF, dan Content-Type bila ada body). */
export const jsonHeaders = (withBody = false) => ({
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrfToken(),
    ...(withBody ? { 'Content-Type': 'application/json' } : {}),
});

export async function fetchJson(url, options = {}) {
    try {
        const response = await fetchWithCsrf(url, {
            credentials: 'same-origin',
            ...options,
            headers: { ...jsonHeaders(Boolean(options.body)), ...(options.headers || {}) },
        });

        const body = await response.json().catch(() => ({}));

        return { ok: response.ok, status: response.status, body, offline: false };
    } catch (e) {
        return { ok: false, status: 0, body: {}, offline: true };
    }
}

/** Ubah body berisi `errors` Laravel menjadi map field → pesan (satu pesan per field). */
export function toFieldErrors(body = {}) {
    const errors = {};

    Object.entries(body.errors || {}).forEach(([key, value]) => {
        errors[key] = Array.isArray(value) ? value[0] : value;
    });

    if (!errors._form && body.message && Object.keys(errors).length === 0) {
        errors._form = body.message;
    }

    return errors;
}

/** Kirim payload sebagai JSON via fetchJson (POST default). */
export const submitJson = (url, payload, method = 'POST') => fetchJson(url, { method, body: JSON.stringify(payload) });
