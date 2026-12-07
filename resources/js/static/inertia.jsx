/**
 * resources/js/static/inertia.jsx
 * Adaptor "Inertia-like" untuk SPA statis: router, Link, Head, usePage, useForm, dan navigasi tanpa reload penuh.
 */
import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import { fetchJson, isServerMode, submitForm, toFieldErrors } from '../lib/api';
import { addCartItem, createOrder, removeCart, updateCart } from './store';

const NavigationContext = createContext({ navigate: () => {}, url: '/' });

/**
 * Navigasi internal: ubah URL via history.pushState + event popstate (SPA), atau pindah halaman
 * penuh untuk domain eksternal. @param {string} href tujuan
 */
function go(href) {
    const target = new URL(href, window.location.origin);
    if (target.origin !== window.location.origin) {
        window.location.href = target.href;
        return;
    }
    const next = `${target.pathname}${target.search}${target.hash}`;
    const current = `${window.location.pathname}${window.location.search}${window.location.hash}`;
    if (next === current) return;
    window.history.pushState({}, '', next);
    window.dispatchEvent(new PopStateEvent('popstate'));
    window.scrollTo({ top: 0, behavior: 'auto' });
}

/** Ikuti redirect respons fetch (redirected) dengan navigasi SPA. */
function followRedirect(response) {
    if (!response.redirected) return;

    try {
        go(new URL(response.url, window.location.origin).href);
    } catch (e) {
        // Diamkan; halaman tetap di tempat.
    }
}

/** True bila map error validasi tidak kosong. */
function hasErrors(errors) {
    return Object.keys(errors).length > 0;
}

/**
 * Link — pembungkus <a> yang mencegat klik tautan internal dan mengarahkannya ke navigasi SPA.
 * Tautan eksternal (#/mailto/tel/http) atau klik dengan modifier tetap default.
 */
export function Link({ href, onClick, children, ...props }) {
    const { navigate } = useContext(NavigationContext);
    const external = !href || /^(https?:|mailto:|tel:|#)/.test(href);

    return <a
        href={href}
        onClick={(event) => {
            onClick?.(event);
            if (event.defaultPrevented || external || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            navigate(href);
        }}
        {...props}
    >{children}</a>;
}

/**
 * Head — set document.title dari prop title dan portal-kan children ke <head>.
 * @param {object} props { title, children }
 */
export function Head({ title, children }) {
    useEffect(() => {
        if (title) document.title = title;
    }, [title]);
    if (!children) return null;
    return createPortal(children, document.head);
}

/**
 * usePage — beri akses { url, component, props } halaman aktif dari konteks router.
 * @returns {{url:string, component:string, props:object}}
 */
export function usePage() {
    const { url, component, props } = useContext(NavigationContext);
    return { url, component, props: props || {} };
}

/**
 * useForm — state form dengan submit ke backend Laravel (mode server) atau simulasi lokal.
 * Menangani error validasi 422, sesi kedaluwarsa 419, redirect, dan URL pembayaran; memakai
 * createOrder/navigasi lokal saat di-hosting statis.
 * @param {object} initialData nilai awal form
 */
export function useForm(initialData) {
    const [data, setState] = useState(initialData);
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState({});
    const { navigate } = useContext(NavigationContext);
    const setData = (key, value) => setState((current) => typeof key === 'object' ? key : { ...current, [key]: value });

    const post = async (url, options = {}) => {
        setProcessing(true);
        setErrors({});

        // Di Laravel: kirim ke backend nyata. Di static hosting: simpan lokal.
        if (isServerMode()) {
            try {
                const { response, body, status } = await submitForm(url, data);

                if (status === 422) {
                    const fieldErrors = toFieldErrors(body);
                    setErrors(fieldErrors);
                    options.onError?.(fieldErrors);
                    return;
                }

                if (status === 419) {
                    const fieldErrors = { _form: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.' };
                    setErrors(fieldErrors);
                    options.onError?.(fieldErrors);
                    return;
                }

                if (!response.ok) {
                    if (status === 401) {
                        navigate('/login');
                        return;
                    }
                    const fieldErrors = toFieldErrors(body);
                    if (!hasErrors(fieldErrors)) fieldErrors._form = 'Permintaan gagal. Silakan coba lagi.';
                    setErrors(fieldErrors);
                    options.onError?.(fieldErrors);
                    return;
                }

                options.onSuccess?.(body);

                // Respons JSON dari backend (mis. redirect ke Midtrans Snap / demo).
                const paymentUrl = body?.payment_url || body?.redirect_url;
                if (paymentUrl) {
                    window.location.assign(paymentUrl);
                    return;
                }
                if (body?.redirect) {
                    navigate(body.redirect);
                    return;
                }

                followRedirect(response);
            } catch (e) {
                setErrors({ _form: 'Tidak bisa menghubungi server.' });
                options.onError?.();
            } finally {
                setProcessing(false);
                options.onFinish?.();
            }
            return;
        }

        if (['/login', '/register'].includes(url)) {
            setErrors({ _form: 'Login dan pendaftaran memerlukan server Laravel.' });
            setProcessing(false);
            return;
        }

        const required = Object.entries(data).filter(([key, value]) => ['recipient_name', 'phone', 'address', 'city', 'postal_code', 'email', 'password', 'name', 'password_confirmation'].includes(key) && !value);
        if (required.length > 0) {
            setErrors(Object.fromEntries(required.map(([key]) => [key, 'Kolom ini wajib diisi.'])));
            setProcessing(false);
            return;
        }

        window.setTimeout(() => {
            if (url === '/checkout' || url === '/sketch/checkout') {
                const order = createOrder(data);
                navigate(order ? '/sketch/account/orders' : '/sketch/cart');
            } else {
                navigate('/sketch/home');
            }
            setProcessing(false);
        }, 250);
    };

    return { data, setData, post, processing, errors };
}

/**
 * serverRequest — kirim request HTTP ke backend: POST via form (multipart) dan PATCH/DELETE via JSON.
 * Menangani 401/419/422, redirect, URL pembayaran, dan callback onSuccess/onError/onFinish.
 */
async function serverRequest(url, data, method, options) {
    try {
        if (method !== 'POST') {
            // PATCH/DELETE dikirim sebagai JSON agar Laravel mem-parse body-nya.
            const result = await fetchJson(url, { method, body: JSON.stringify(data || {}) });

            if (result.status === 401) {
                options.onError?.(toFieldErrors(result.body));
                go('/login');
                return;
            }
            if (result.status === 419) {
                options.onError?.({ _form: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.' });
                return;
            }
            if (!result.ok) {
                options.onError?.(toFieldErrors(result.body));
                return;
            }

            options.onSuccess?.(result.body);
            return;
        }

        const { response, body, status } = await submitForm(url, data, 'POST');

        if (status === 401) {
            options.onError?.(toFieldErrors(body));
            go('/login');
            return;
        }

        if (status === 419) {
            options.onError?.({ _form: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.' });
            return;
        }

        if (status === 422 || !response.ok) {
            options.onError?.(toFieldErrors(body));
            return;
        }

        options.onSuccess?.(body);
        const paymentUrl = body?.payment_url || body?.redirect_url;
        if (paymentUrl) {
            window.location.assign(paymentUrl);
            return;
        }
        if (body?.redirect) {
            go(body.redirect);
            return;
        }
        if (url === '/cart') go('/sketch/cart');
        else followRedirect(response);
    } catch (e) {
        options.onError?.({ _form: 'Tidak bisa menghubungi server.' });
    } finally {
        options.onFinish?.();
    }
}

/**
 * router — objek request (post/patch/delete) serupa Inertia. Di mode server dikirim ke backend;
 * di mode statis memutasi store keranjang lokal lalu memicu callback sukses.
 */
export const router = {
    post(url, data, options = {}) {
        if (isServerMode()) {
            serverRequest(url, data, 'POST', options);
            return;
        }

        if (['/login', '/register'].includes(url)) {
            options.onError?.({ _form: 'Login dan pendaftaran memerlukan server Laravel.' });
            return;
        }

        if (url === '/cart') addCartItem(data);
        options.onSuccess?.();
        options.onFinish?.();

        if (url === '/cart') go('/sketch/cart');
    },
    patch(url, data, options = {}) {
        if (isServerMode()) {
            serverRequest(url, data, 'PATCH', options);
            return;
        }

        updateCart(url.split('/').pop(), data.qty);
        options.onSuccess?.();
        options.onFinish?.();
    },
    delete(url, options = {}) {
        if (isServerMode()) {
            serverRequest(url, {}, 'DELETE', options);
            return;
        }

        removeCart(url.split('/').pop());
        options.onSuccess?.();
        options.onFinish?.();
    },
};

/**
 * StaticRouter — penyedia konteks router untuk SPA statis: lacak URL aktif, ambil user (auth) saat
 * mode server, dan sediakan navigate() ke konsumen (Link/usePage/useForm).
 */
export function StaticRouter({ children, component }) {
    const [url, setUrl] = useState(() => window.location.pathname + window.location.search);
    const [authUser, setAuthUser] = useState(null);

    useEffect(() => {
        const onPopState = () => setUrl(window.location.pathname + window.location.search);
        window.addEventListener('popstate', onPopState);
        return () => window.removeEventListener('popstate', onPopState);
    }, []);

    // Status login untuk halaman yang membutuhkan (mis. upload foto kaki).
    useEffect(() => {
        if (!isServerMode()) return undefined;
        let alive = true;
        fetchJson('/auth/user').then((result) => {
            if (alive && result.ok) setAuthUser(result.body.user || null);
        });
        return () => { alive = false; };
    }, [url]);

    const value = useMemo(() => ({
        url,
        component,
        props: { auth: { user: authUser } },
        navigate(href) {
            go(href);
        },
    }), [url, component, authUser]);

    return <NavigationContext.Provider value={value}>{children}</NavigationContext.Provider>;
}
