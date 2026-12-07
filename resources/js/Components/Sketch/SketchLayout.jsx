/**
 * resources/js/Components/Sketch/SketchLayout.jsx
 * Layout storefront Sketch: header + navigasi (desktop & drawer mobile), breadcrumb alur, footer, dan util format Rupiah.
 */
import React, { useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { useLanguage } from '../../lib/i18n';
import { fetchJson, isServerMode, jsonHeaders } from '../../lib/api';

/** Daftar item navigasi utama storefront Sketch (path + label + ikon). */
const NAV = [
    { href: '/sketch/home',      label: 'Home',       icon: 'fa-house-chimney' },
    { href: '/sketch/home-v2',   label: 'Homepage v2', icon: 'fa-wand-magic-sparkles' },
    { href: '/sketch/shop',      label: 'Shop',       icon: 'fa-store' },
    { href: '/sketch/custom',    label: 'Custom',     icon: 'fa-sliders' },
    { href: '/sketch/our-story', label: 'Our Story',  icon: 'fa-book-open' },
    { href: '/sketch/sizing',    label: 'Sizing',     icon: 'fa-ruler-combined' },
];

/** Format angka menjadi teks Rupiah (id-ID, tanpa desimal) untuk ditampilkan di UI. */
const fmt = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);

/** Peta nama komponen halaman → href nav untuk menandai menu aktif sebagai fallback. */
const ACTIVE_BY_PROP = {
    'Home': '/sketch/home',
    'HomeV2': '/sketch/home-v2',
    'Shop': '/sketch/shop',
    'Collection': '/sketch/shop',
    '3D Custom': '/sketch/custom',
    'Craft': '/sketch/our-story',
    'Size Guide': '/sketch/sizing',
};

/**
 * Tentukan href nav aktif dari URL halaman saat ini (prefix match terhadap daftar NAV).
 * @returns {string} href nav yang aktif, atau '' bila tak cocok
 */
function useActiveNavHref() {
    const { url } = usePage();
    const path = url.split('?')[0].replace(/\/+$/, '') || '/';
    const matched = NAV.find((item) => path === item.href || path.startsWith(`${item.href}/`));
    return matched ? matched.href : '';
}

/* Subtle "preview" marker replacing the loud wireframe banner. */
/** SketchBadge — strip penanda halus "preview konsep" di atas header. */
function SketchBadge() {
    return (
        <div className="text-center py-2" style={{ background: '#2e2f24', borderBottom: '1px solid rgba(91,71,68,.22)' }}>
            <span className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.22em', textTransform: 'uppercase', color: 'rgba(230,200,119,.75)' }}>
                <i className="fas fa-circle-notch mr-2" style={{ fontSize: 9 }} />
                Concept Interface Â· Functional Flow Preview
            </span>
        </div>
    );
}

/** BrandMark — wordmark SHOESHOP.ID dengan sub-label (varian teks/gelap). */
function BrandMark({ light = true }) {
    return (
        <span className="d-inline-flex align-items-center">
            <span className="d-flex flex-column" style={{ lineHeight: 1 }}>
                <span className="hm-display" style={{ fontSize: 19, fontWeight: 800, letterSpacing: '-.06em', color: light ? '#2e2f24' : '#2e2f24' }}>
                    SHOE<span className="hm-gold-text">SHOP</span>.ID
                </span>
                <span className="hm-mono" style={{ fontSize: 8.5, letterSpacing: '.16em', color: '#64634f', marginTop: 3 }}>
                    DAILY CASUAL LEATHER
                </span>
            </span>
        </span>
    );
}

/** Ambil inisial untuk avatar dari nama/email user. */
function profileInitial(user) {
    const source = (user?.name || user?.email || 'U').trim();
    return source.charAt(0).toUpperCase() || 'U';
}

/**
 * Header — header storefront: toggle bahasa, logo, avatar/login, ikon keranjang, tombol menu,
 * nav utama (dengan penanda aktif), dan drawer menu mobile. Mengambil user (mode server),
 * mengunci scroll saat drawer terbuka, dan memberi efek "scrolled".
 */
function Header({ active }) {
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const [user, setUser] = useState(null);
    const { language, setLanguage, t } = useLanguage();
    const { url } = usePage();
    const activeHref = useActiveNavHref() || ACTIVE_BY_PROP[active] || '';

    useEffect(() => {
        if (!isServerMode()) return undefined;
        let alive = true;
        fetchJson('/auth/user').then((result) => {
            if (alive && result.ok) setUser(result.body.user || null);
        });
        return () => { alive = false; };
    }, [url]);

    const logout = () => {
        if (!isServerMode()) {
            window.location.assign('/sketch/home');
            return;
        }
        fetch('/logout', { method: 'POST', credentials: 'same-origin', headers: jsonHeaders() })
            .finally(() => window.location.assign('/sketch/home'));
    };

    useEffect(() => {
        if (!open) return undefined;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => { document.body.style.overflow = previousOverflow; };
    }, [open]);

    useEffect(() => {
        const on = () => setScrolled(window.scrollY > 24);
        on();
        window.addEventListener('scroll', on, { passive: true });
        return () => window.removeEventListener('scroll', on);
    }, []);

    const label = (key) => ({ home: t.nav.home, collection: t.nav.collection, custom: t.nav.custom, craft: t.nav.craft, sizing: t.nav.sizing }[key] || key);

    return (
        <>
            <header className={`hm-header${scrolled ? ' is-scrolled' : ''}`}>
        <div className="hm-header-inner">
            <div className="hm-header-top">
                <div className="hm-header-top-left">
                    <div className="hm-lang-toggle" role="group" aria-label="Language">
                        <button type="button" className={language === 'id' ? 'is-active' : ''} onClick={() => setLanguage('id')}>ID</button>
                        <button type="button" className={language === 'en' ? 'is-active' : ''} onClick={() => setLanguage('en')}>EN</button>
                    </div>
                </div>
                <Link href="/sketch/home" className="hm-brand" aria-label="SHOESHOP.ID home">SHOESHOP<span style={{ color: 'var(--hm-leather)' }}>.</span>ID</Link>
                <div className="hm-header-top-right">
                    {user
                        ? <Link href="/sketch/account/profile" className="hm-header-icon hm-avatar" aria-label="Profil" title={user.name || 'Profil'}>
                            {user.avatar_url
                                ? <img src={user.avatar_url} alt="" className="hm-avatar__img" />
                                : profileInitial(user)}
                          </Link>
                        : <Link href="/login" className="hm-header-icon" aria-label="Masuk"><i className="far fa-user" /></Link>}
                    <Link href="/sketch/cart" className="hm-header-icon" aria-label="Keranjang"><i className="fas fa-bag-shopping" aria-hidden="true" /><span className="hm-cart-badge" aria-hidden="true">0</span></Link>
                    <button type="button" className="hm-menu-btn" aria-label="Buka menu" aria-expanded={open} onClick={() => setOpen(true)}>
                        <i className="fas fa-bars" />
                    </button>
                </div>
            </div>
            <nav className="hm-nav-main" aria-label="Primary navigation">
                {NAV.map((item) => (
                    <Link key={item.href} href={item.href} aria-current={activeHref === item.href ? 'page' : undefined}>{item.label}</Link>
                ))}
                {user?.is_admin && <Link href="/admin/orders">Admin</Link>}
            </nav>
        </div>
            </header>
        {open && (
            <div className="hm-mobile-drawer is-open" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                <div className="hm-mobile-drawer-head">
                    <Link href="/sketch/home" className="hm-brand" onClick={() => setOpen(false)}>SHOESHOP.ID</Link>
                    <button type="button" className="hm-menu-btn" aria-label="Tutup menu" onClick={() => setOpen(false)}>
                        <i className="fas fa-times" />
                    </button>
                </div>
                <nav aria-label="Menu mobile">
                    {NAV.map((item) => (
                        <Link key={item.href} href={item.href} onClick={() => setOpen(false)} aria-current={activeHref === item.href ? 'page' : undefined}>{item.label}</Link>
                    ))}
                    <Link href="/sketch/cart" onClick={() => setOpen(false)}>{t.nav.cart}</Link>
                    {user
                        ? <Link href="/sketch/account/profile" onClick={() => setOpen(false)}>Profil</Link>
                        : <Link href="/login" onClick={() => setOpen(false)}>Masuk</Link>}
                    {user?.is_admin && <Link href="/admin/orders" onClick={() => setOpen(false)}>Admin</Link>}
                    {user && <a href="/logout" onClick={(event) => { event.preventDefault(); setOpen(false); logout(); }}>Keluar</a>}
                </nav>
            </div>
        )}
        </>
    );
}
/** FlowBreadcrumb — jejak langkah alur pesanan (done/aktif/pending) dengan tautan per langkah. */
function FlowBreadcrumb({ steps }) {
    return (
        <div className="hm-flow" role="navigation" aria-label="Alur pesanan" style={{ background: '#faf7f1', borderBottom: '1px solid rgba(46,47,36,.07)' }}>
            <div className="hm-container py-2 d-flex flex-wrap align-items-center gap-1" style={{ fontSize: 11.5 }}>
                <span className="hm-mono mr-2" style={{ letterSpacing: '.14em', textTransform: 'uppercase', color: '#a49c8d' }}>
                    <i className="fas fa-diagram-project mr-1" /> Alur
                </span>
                {steps.map((s, i) => (
                    <React.Fragment key={i}>
                        {s.href ? (
                            <Link href={s.href} className="text-decoration-none d-inline-flex align-items-center"
                                style={{ color: s.active ? '#5b4744' : '#64634f', fontWeight: s.active ? 800 : 600 }}>
                                <span className="d-inline-flex align-items-center justify-content-center mr-1"
                                    style={{
                                        width: 19, height: 19, borderRadius: '50%', fontSize: 10,
                                        background: s.done ? '#4c6338' : s.active ? '#5b4744' : 'rgba(46,47,36,.1)',
                                        color: s.done || s.active ? '#fff' : '#64634f',
                                    }}>
                                    {s.done ? <i className="fas fa-check" style={{ fontSize: 8 }} /> : i + 1}
                                </span>
                                {s.label}
                            </Link>
                        ) : (
                            <span className="d-inline-flex align-items-center" style={{ color: s.active ? '#5b4744' : '#64634f', fontWeight: s.active ? 800 : 600 }}>
                                <span className="d-inline-flex align-items-center justify-content-center mr-1"
                                    style={{
                                        width: 19, height: 19, borderRadius: '50%', fontSize: 10,
                                        background: s.done ? '#4c6338' : s.active ? '#5b4744' : 'rgba(46,47,36,.1)',
                                        color: s.done || s.active ? '#fff' : '#64634f',
                                    }}>
                                    {s.done ? <i className="fas fa-check" style={{ fontSize: 8 }} /> : i + 1}
                                </span>
                                {s.label}
                            </span>
                        )}
                        {i < steps.length - 1 && <i className="fas fa-angle-right mx-1" style={{ color: '#c9c2b6', fontSize: 10 }} />}
                    </React.Fragment>
                ))}
            </div>
        </div>
    );
}

/** Footer — footer storefront: brand, navigasi ringkas, tautan legal, dan kontak. */
function Footer() {
    const { t } = useLanguage();
    return (
        <footer className="hm-footer">
            <div className="hm-footer-grid">
                <div className="hm-footer-brand">
                    <Link href="/sketch/home" className="hm-brand">SHOESHOP<span style={{ color: 'var(--hm-leather)' }}>.</span>ID</Link>
                    <p>Sepatu kulit handmade yang dibuat per pesanan. Dibuat dengan presisi, dirancang untuk bertahan lama.</p>
                </div>
                <div className="hm-footer-col">
                    <h4>{t.footer.navigate}</h4>
                    {NAV.slice(0, 4).map((item) => <Link key={item.href} href={item.href}>{item.label}</Link>)}
                </div>
                <div className="hm-footer-col">
                    <h4>{t.footer.legal}</h4>
                    <Link href="/sketch/terms">{t.footer.terms}</Link>
                    <Link href="/sketch/privacy">{t.footer.privacy}</Link>
                    <Link href="/sketch/warranty">{t.footer.warranty}</Link>
                </div>
                <div className="hm-footer-col">
                    <h4>{t.footer.contact}</h4>
                    <p>Bandung, Indonesia</p>
                    <a href="https://wa.me/6281234567890">WhatsApp</a>
                    <a href="https://instagram.com/shoeshop.id">Instagram</a>
                </div>
            </div>
            <div className="hm-footer-bottom">
                <span>© {new Date().getFullYear()} SHOESHOP.ID</span>
                <span>Handmade in Indonesia</span>
            </div>
        </footer>
    );
}
/**
 * SketchLayout — pembungkus halaman storefront: set <Head> title, skip-link aksesibilitas,
 * Header, main konten, dan Footer. Menambah class per-halaman (hm-page-*) dari nama komponen Inertia.
 * @param {object} props { title, active, breadcrumb, children, transparentHeader }
 */
export default function SketchLayout({ title, active, breadcrumb, children, transparentHeader = false }) {
    const { component } = usePage();
    const page = component.split('/').pop().replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase();

    return (
        <div className={`d-flex flex-column hm-body hm-storefront hm-page-${page} ${transparentHeader ? 'hm-layout-overlay' : ''}`} style={{ minHeight: '100vh' }}>
            <a href="#storefront-main" className="hm-skip-link">Lewati ke konten</a>
            <Head title={title || 'ShoeShop â€” Daily Casual Leather'} />
            <Header active={active} />
            <main id="storefront-main" tabIndex={-1} className="flex-grow-1">{children}</main>
            <Footer />
        </div>
    );
}

export { fmt, SketchLayout, Header, FlowBreadcrumb, Footer };
