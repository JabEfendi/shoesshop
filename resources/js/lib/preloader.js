/**
 * resources/js/lib/preloader.js
 * Kendali preloader kunjungan pertama: progres & kapan halaman nyata ditampilkan (chunk + fonts + gambar + hero 3D).
 */
/*
 * First-visit preloader. The markup and critical CSS live in the HTML shell so
 * the spinner paints before the bundle arrives; this module only drives the
 * progress and decides when the real page is ready to be revealed.
 *
 * It waits for: the lazy page chunk + first paint, window load (styles/scripts),
 * webfonts, eager images, and (on desktop Home) the 3D hero model. Every wait is
 * time-boxed so a slow asset can never trap the visitor behind the overlay.
 */

const MIN_VISIBLE_MS = 700;
const PAGE_MOUNT_TIMEOUT_MS = 8000;
const IMAGE_TIMEOUT_MS = 3000;
const HERO_SETTLE_MS = 300;
const HERO_TIMEOUT_MS = 6500;

/** Promise yang resolve setelah ms milidetik (pembungkus setTimeout). */
const sleep = (ms) => new Promise((resolve) => { window.setTimeout(resolve, ms); });

/** Tunggu sampai React selesai mount (container #app berisi & loader page hilang), dengan timeout. */
function waitForPageMount() {
    const app = document.getElementById('app');
    if (!app) return Promise.resolve();

    const mounted = () => app.childElementCount > 0 && !app.querySelector('.hm-page-loader');
    if (mounted()) return Promise.resolve();

    return new Promise((resolve) => {
        let timer = 0;
        const observer = new MutationObserver(() => {
            if (!mounted()) return;
            observer.disconnect();
            window.clearTimeout(timer);
            resolve();
        });
        observer.observe(app, { childList: true, subtree: true });
        timer = window.setTimeout(() => {
            observer.disconnect();
            resolve();
        }, PAGE_MOUNT_TIMEOUT_MS);
    });
}

/** Tunggu event window 'load' (style/script selesai) atau langsung bila dokumen sudah complete. */
function waitForWindowLoad() {
    if (document.readyState === 'complete') return Promise.resolve();
    return new Promise((resolve) => window.addEventListener('load', resolve, { once: true }));
}

/** Tunggu document.fonts.ready (webfonts), atau resolve segera bila API tak tersedia. */
function waitForFonts() {
    try {
        return document.fonts?.ready ?? Promise.resolve();
    } catch {
        return Promise.resolve();
    }
}

/** Tunggu semua <img> eager termuat (atau error/timeout) agar tidak ada pop-in setelah reveal. */
function waitForEagerImages() {
    const images = [...document.images].filter((img) => img.loading !== 'lazy');
    return Promise.all(images.map((img) => {
        if (img.complete) return Promise.resolve();
        return new Promise((resolve) => {
            const done = () => {
                img.removeEventListener('load', done);
                img.removeEventListener('error', done);
                resolve();
            };
            img.addEventListener('load', done);
            img.addEventListener('error', done);
            window.setTimeout(done, IMAGE_TIMEOUT_MS);
        });
    }));
}

/** Tunggu model hero 3D siap (event shoesshop:hero-ready) bila halaman memakainya; resolve segera jika tidak. */
function waitForHero() {
    if (!window.__SHOESSHOP_HERO_3D__) return Promise.resolve(true);
    if (window.__SHOESSHOP_HERO_READY__) return Promise.resolve(true);

    return new Promise((resolve) => {
        let timer = 0;
        const done = () => {
            window.removeEventListener('shoesshop:hero-ready', done);
            window.clearTimeout(timer);
            resolve(true);
        };
        window.addEventListener('shoesshop:hero-ready', done, { once: true });
        timer = window.setTimeout(done, HERO_TIMEOUT_MS);
    });
}

/**
 * initPreloader — jadikan elemen #boot-preloader aktif satu kali. Menggerakkan progres bertahap,
 * menunggu seluruh aset (chunk, load, fonts, gambar, hero 3D) dengan batas waktu masing-masing,
 * lalu menyembunyikan/menghapus overlay setelah tampil minimal MIN_VISIBLE_MS.
 */
export function initPreloader() {
    const el = document.getElementById('boot-preloader');
    if (!el || el.dataset.ready) return;
    el.dataset.ready = '1';

    const bar = el.querySelector('[data-preloader-bar]');
    const status = el.querySelector('[data-preloader-status]');
    const started = window.__bootPreloaderStart || performance.now();
    let progress = 0;

    const setProgress = (value) => {
        progress = Math.max(progress, Math.min(100, Math.round(value)));
        el.style.setProperty('--bp-progress', String(progress / 100));
        bar?.setAttribute('aria-valuenow', String(progress));
        if (status) status.textContent = progress >= 100 ? 'Siap' : `Memuat ${progress}%`;
    };

    const reveal = async () => {
        const elapsed = performance.now() - started;
        if (elapsed < MIN_VISIBLE_MS) await sleep(MIN_VISIBLE_MS - elapsed);
        setProgress(100);
        el.classList.add('boot-preloader--done');
        document.documentElement.classList.remove('boot-loading');
        window.setTimeout(() => el.remove(), 600);
    };

    (async () => {
        setProgress(8);
        await new Promise((resolve) => window.requestAnimationFrame(() => window.requestAnimationFrame(resolve)));
        setProgress(24);

        await waitForPageMount();
        setProgress(42);

        await Promise.all([waitForWindowLoad(), waitForFonts()]);
        setProgress(58);

        await waitForEagerImages();
        setProgress(72);

        await sleep(HERO_SETTLE_MS);
        setProgress(84);
        const heroPending = window.__SHOESSHOP_HERO_3D__ && !window.__SHOESSHOP_HERO_READY__;
        if (heroPending && status) status.textContent = `Menyiapkan sepatu 3D · ${progress}%`;
        await waitForHero();
        setProgress(94);

        await reveal();
    })().catch(reveal);
}
