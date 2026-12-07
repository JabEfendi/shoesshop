/**
 * resources/js/lib/useQueryState.js
 * Hook state yang disinkronkan dengan query string URL (persist filter/pencarian, dukung back/forward).
 */
import { useCallback, useEffect, useState } from 'react';

/** Baca satu parameter query dari URL; kembalikan fallback bila tidak ada (SSR → fallback). */
const readParam = (name, fallback) => {
    if (typeof window === 'undefined') return fallback;
    const value = new URLSearchParams(window.location.search).get(name);
    return value === null ? fallback : value;
};

/**
 * State yang disimpan di query string.
 *
 * Dipakai untuk filter/pencarian katalog supaya pilihan tidak hilang saat
 * komponen di-mount ulang (mis. karena event `shoesshop:change` dari store
 * statis), saat refresh, atau saat tombol back/forward ditekan.
 */
export function useQueryState(name, fallback) {
    const [value, setValue] = useState(() => readParam(name, fallback));

    useEffect(() => {
        const sync = () => setValue(readParam(name, fallback));
        window.addEventListener('popstate', sync);
        return () => window.removeEventListener('popstate', sync);
    }, [name, fallback]);

    useEffect(() => {
        const url = new URL(window.location.href);
        if (value === null || value === '' || value === fallback) {
            url.searchParams.delete(name);
        } else {
            url.searchParams.set(name, String(value));
        }

        const next = `${url.pathname}${url.search}${url.hash}`;
        const current = `${window.location.pathname}${window.location.search}${window.location.hash}`;
        if (next !== current) {
            window.history.replaceState(window.history.state, '', next);
        }
    }, [name, value, fallback]);

    const update = useCallback((next) => {
        setValue((prev) => (typeof next === 'function' ? next(prev) : next));
    }, []);

    return [value, update];
}
