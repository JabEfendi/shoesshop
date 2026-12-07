/** resources/js/Pages/Sketch/Home.jsx
 * Landing page utama (versi 1): hero journey scroll + stage 3D, galeri, proses pembuatan, rail koleksi, best seller, dan newsletter.
 */
import { Head, Link } from '@inertiajs/react';
import { lazy, Suspense, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import '../../../css/home.css';
import { Marquee, useParallax, usePointerParallax } from '../../Components/Parallax';
import { useHorizontalRail, usePageParallax } from '../../lib/usePageParallax';
import { useLanguage } from '../../lib/i18n';
import { isServerMode, submitJson } from '../../lib/api';
import { Footer as SiteFooter, Header as SiteHeader } from '../../Components/Sketch/SketchLayout';

const HomeShoeScene = lazy(() => import('../../Components/Sketch/HomeShoeScene'));
// Scene 3D hero di-lazy-load agar landing cepat; hanya dimuat untuk device yang mendukung.

const clamp01 = (value) => Math.max(0, Math.min(1, value));
// clamp01(): batasi nilai ke rentang 0..1 untuk perhitungan progres scroll.

/** Hook progres 'journey' hero: memetakan posisi scroll ke banyak CSS variable
 * untuk animasi hero/story/aura/photo pada section sticky.
 * 
 * @param {Object} sectionRef - Ref section pemicu scroll.
 * @param {Object} stickyRef - Ref elemen sticky penerima variable.
 * @param {Object} progressRef - Ref angka progres (0..1) untuk scene 3D.
 */
function useJourneyProgress(sectionRef, stickyRef, progressRef) {
    useEffect(() => {
        const el = sectionRef.current;
        if (!el) return undefined;
        let frame = 0;
        const update = () => {
            frame = 0;
            const rect = el.getBoundingClientRect();
            const travel = Math.max(1, el.offsetHeight - window.innerHeight);
            const progress = clamp01(-rect.top / travel);
            if (progressRef) progressRef.current = progress;

            const host = stickyRef.current;
            if (!host) return;
            const story = clamp01((progress - 0.56) * 3.4);
            host.style.setProperty('--journey', progress.toFixed(4));
            host.style.setProperty('--hero-opacity', clamp01(1 - progress * 2.7).toFixed(3));
            host.style.setProperty('--hero-y', `${(-progress * 90).toFixed(1)}px`);
            host.style.setProperty('--story-opacity', story.toFixed(3));
            host.style.setProperty('--story-y', `${((1 - story) * 44).toFixed(1)}px`);
            host.style.setProperty('--world-x', `${(-progress * 20).toFixed(2)}vw`);
            host.style.setProperty('--aura-a', `${(-progress * 120).toFixed(1)}px`);
            host.style.setProperty('--aura-b', `${(progress * 80).toFixed(1)}px`);
            host.style.setProperty('--photo-x', `${(-progress * 42).toFixed(2)}vw`);
        };
        const onScroll = () => {
            if (!frame) frame = window.requestAnimationFrame(update);
        };
        update();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
            if (frame) window.cancelAnimationFrame(frame);
        };
    }, [sectionRef, stickyRef, progressRef]);
}

/** Cek dukungan WebGL untuk memutuskan boleh/tidaknya render scene 3D.
 * 
 * @returns {boolean}
 */
function canRenderWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch {
        return false;
    }
}

/** Hook penentu kelayakan scene 3D (desktop, bukan reduced-motion, tanpa save-data, WebGL tersedia).
 * 
 * @param {{flag?: string|null, event?: string|null}} [opts] - Nama flag global & event yang dipancarkan saat aktif.
 * @returns {boolean}
 */
function useScene3D({ flag = null, event = null } = {}) {
    const [enabled, setEnabled] = useState(false);

    useEffect(() => {
        const desktop = window.matchMedia('(min-width: 1024px)');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        const saveData = navigator.connection?.saveData === true;
        let timer = 0;
        const update = () => {
            const next = desktop.matches && !reduced.matches && !saveData && canRenderWebGL();
            if (flag) window[flag] = next;
            if (next && event) window.dispatchEvent(new Event(event));
            setEnabled(next);
        };
        timer = window.setTimeout(update, 250);
        desktop.addEventListener?.('change', update);
        reduced.addEventListener?.('change', update);
        return () => {
            window.clearTimeout(timer);
            desktop.removeEventListener?.('change', update);
            reduced.removeEventListener?.('change', update);
        };
    }, [flag, event]);

    return enabled;
}

/** Aktifkan scene 3D hero (menyetel flag & event khusus hero).
 * 
 * @returns {boolean}
 */
function useHome3D() {
    return useScene3D({ flag: '__SHOESSHOP_HERO_3D__', event: 'shoesshop:hero-3d' });
}

/** Aktifkan scene 3D untuk section proses (tanpa flag/event global).
 * 
 * @returns {boolean}
 */
function useStory3D() {
    return useScene3D();
}

const TAGLINE = 'Made by hand, worn for years, repaired to keep going.';
const PROOF = ['Full grain', 'Goodyear welt', 'Handmade in Indonesia', 'Re solable'];

/** Ikon sepatu SVG dekoratif untuk section penutup.
 * 
 * @param {{className?: string}} props
 * @returns {JSX.Element}
 */
function ShoeMark({ className = '' }) {
    return <svg className={`shoe-mark ${className}`} viewBox="0 0 118 72" aria-hidden="true"><path d="M18 12c12 3 18 11 25 26 9 17 27 18 43 20 15 2 23 7 23 15H13C3 73 1 66 5 58l8-16c3-7 2-17 5-30Z" fill="currentColor" /><path d="M27 23c7 3 12 8 17 17M45 20c7 4 13 10 17 19M63 30c6 3 12 7 16 12" fill="none" stroke="#f3eee1" strokeWidth="3" strokeLinecap="round" /></svg>;
}

/** Hook reveal per-section: menandai elemen [data-reveal] saat masuk viewport.
 * 
 * @returns {Object} Ref root container.
 */
function useSectionReveal() {
    const root = useRef(null);

    useEffect(() => {
        const host = root.current;
        if (!host) return undefined;
        const targets = Array.from(host.querySelectorAll('[data-reveal]'));
        if (!targets.length) return undefined;

        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        if (reduced || typeof IntersectionObserver === 'undefined') {
            targets.forEach((target) => { target.setAttribute('data-revealed', ''); target.classList.add('is-visible'); });
            return undefined;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.setAttribute('data-revealed', '');
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

        targets.forEach((target) => observer.observe(target));
        return () => observer.disconnect();
    }, []);

    return root;
}

/** Hero 'journey' scroll-driven: teks hero memudar, cerita muncul, stage 3D mengikuti progres.
 * 
 * @param {{boot: Object, t: Object, hero3D: boolean, sceneReady: boolean, onReady: Function, progressRef: Object}} props
 * @returns {JSX.Element}
 */
function HeroJourney({ boot, t, hero3D, sceneReady, onReady, progressRef }) {
    const sectionRef = useRef(null);
    const stickyRef = useRef(null);
    usePointerParallax({ targetRef: stickyRef });
    useJourneyProgress(sectionRef, stickyRef, progressRef);

    const story = DEPTH_CHAPTERS[0];
    const titleLines = String(t.home.title).split('\n');

    return <section ref={sectionRef} className="shoe-journey" aria-labelledby="hero-title">
        <div ref={stickyRef} className="shoe-journey__sticky">
            <div className="shoe-journey__bg" aria-hidden="true">
                <span className="shoe-journey__word">walk on</span>
                <span className="shoe-journey__aura shoe-journey__aura--one" />
                <span className="shoe-journey__aura shoe-journey__aura--two" />
                <span className="shoe-journey__aura shoe-journey__aura--three" />
            </div>

            <div className={`shoe-journey__scene${sceneReady ? ' is-live' : ''}`} aria-hidden="true">
                {boot && <div className="shoe-journey__photo"><ParallaxImage eager speed={.05} className="shoe-media" src={boot.image} alt={boot.name} /></div>}
                {hero3D && <Suspense fallback={null}><HomeShoeScene progressRef={progressRef} onReady={onReady} /></Suspense>}
            </div>

            <div className="shoe-journey__copy shoe-journey__copy--hero">
                <p className="shoe-eyebrow">{t.home.eyebrow}</p>
                <h1 id="hero-title">{titleLines.map((line, index) => <span key={`${line}-${index}`}>{line}</span>)}</h1>
                <p>{t.home.body}</p>
                <div className="shoe-actions"><Link href="/sketch/shop" className="shoe-button shoe-button--primary">{t.home.shop} <span aria-hidden="true">&rarr;</span></Link><Link href="/sketch/custom" className="shoe-button shoe-button--secondary">{t.home.studio}</Link></div>
                <p className="shoe-journey__proof">Full grain leather · Goodyear welted · Re solable</p>
            </div>

            <div className="shoe-journey__copy shoe-journey__copy--story" aria-live="polite">
                <p className="shoe-eyebrow">{story.kicker}</p>
                <h2 id="journey-story-title">{story.title.map((line) => <span key={line}>{line}</span>)}</h2>
                <p>{story.body}</p>
                <span className="shoe-journey__tag">{story.tag}</span>
            </div>

            <div className="shoe-journey__orbit" aria-hidden="true">
                <span className="shoe-journey__orbit-label shoe-journey__orbit-label--a">full grain</span>
                <span className="shoe-journey__orbit-label shoe-journey__orbit-label--b">goodyear welt</span>
                <span className="shoe-journey__orbit-label shoe-journey__orbit-label--c">re solable</span>
                <span className="shoe-journey__orbit-label shoe-journey__orbit-label--d">made in indonesia</span>
            </div>

            <div className="shoe-journey__rail" aria-hidden="true">
                <span className="shoe-journey__rail-bar"><i /></span>
                <span className="shoe-journey__rail-label">
                    <b className="shoe-journey__rail-a">01 / 02</b>
                    <b className="shoe-journey__rail-b">02 / 02</b>
                </span>
            </div>

            <a href="#collection" className="shoe-journey__cue">find your pair <span aria-hidden="true">&darr;</span></a>
        </div>
    </section>;
}

/** Gambar dengan lapisan parallax ringan (dipakai di beberapa section).
 * 
 * @param {{src: string, alt: string, className?: string, speed?: number, zoom?: number, eager?: boolean}} props
 * @returns {JSX.Element}
 */
function ParallaxImage({ src, alt, className, speed = .08, zoom = 0, eager = false }) {
    const layer = useParallax(speed, { max: 32, cover: true, scale: zoom });
    return <div className={className}><div ref={layer} className="shoe-media__layer"><img src={src} alt={alt} loading={eager ? 'eager' : 'lazy'} decoding="async" /></div></div>;
}

const PRODUCT_DRIFT = [0.055, -0.04, 0.06, -0.05, 0.045, -0.05, 0.055, -0.045, 0.05, -0.055];
const BESTSELLERS = ['boots', 'chelsea', 'derby', 'docmart'];

/** Kartu produk dengan parallax, galeri foto (prev/next), dan badge opsional.
 * 
 * @param {{model: Object, index: number, badge?: string, aligned?: boolean}} props
 * @returns {JSX.Element}
 */
function ProductCard({ model, index, badge, aligned = false }) {
    const drift = useParallax(PRODUCT_DRIFT[index % PRODUCT_DRIFT.length], { max: 26, cover: true });
    const images = useMemo(() => [...new Set([model.image, ...(model.gallery || [])].filter(Boolean))], [model]);
    const [active, setActive] = useState(0);
    const current = images[active] || model.image;

    const step = (event, delta) => {
    // step(): pindah foto galeri; hentikan propagasi agar tidak memicu klik kartu.
        event.preventDefault();
        event.stopPropagation();
        setActive((value) => Math.max(0, Math.min(images.length - 1, value + delta)));
    };

    return <article className={`shoe-product shoe-product--${!aligned && index % 2 ? 'offset' : 'base'}`}>
        <div className="shoe-product__photo">
            <Link href={`/sketch/shop/${model.slug}`} className="shoe-product__media" aria-label={`Lihat ${model.name}`}>
                <div ref={drift} className="shoe-product__layer"><img src={current} alt={`${model.name} - foto ${active + 1}`} loading="lazy" fetchpriority="low" decoding="async" /></div>
            </Link>
            {badge
                ? <span className="shoe-product__badge">{badge}</span>
                : <span>{String(index + 1).padStart(2, '0')}</span>}
            {images.length > 1 && <div className="shoe-product__nav">
                <button type="button" className="shoe-product__nav-button shoe-product__nav-button--prev" aria-label="Foto sebelumnya" onClick={(event) => step(event, -1)} disabled={active === 0}>
                    <i className="fas fa-chevron-left" />
                </button>
                <button type="button" className="shoe-product__nav-button shoe-product__nav-button--next" aria-label="Foto berikutnya" onClick={(event) => step(event, 1)} disabled={active === images.length - 1}>
                    <i className="fas fa-chevron-right" />
                </button>
            </div>}
        </div>
        <div className="shoe-product__copy"><p>{model.type === 'casual' ? 'Daily casual' : 'Smart formal'}</p><h3>{model.name}</h3><Link href={`/sketch/custom/${model.slug}`}>Customize this pair <span aria-hidden="true">&rarr;</span></Link></div>
    </article>;
}

const DEPTH_CHAPTERS = [
    {
        kicker: 'the upper',
        tag: 'full grain leather',
        title: ['Grain that', 'ages with you.'],
        body: 'Every panel is cut so the leather keeps its character, softening into a patina that is only yours.',
    },
    {
        kicker: 'the welt',
        tag: 'goodyear welt',
        title: ['Stitched to', 'outlast trends.'],
        body: 'A stitched welt joins upper and sole without glue, so the pair can be opened, repaired, and worn again.',
    },
    {
        kicker: 'the sole',
        tag: 're-solable',
        title: ['Made to keep', 'walking on.'],
        body: 'When the sole wears thin, it is replaced rather than thrown away. One pair, many seasons.',
    },
];

/** Rail koleksi horizontal yang digerakkan scroll (sticky).
 * 
 * @param {{models: Array}} props
 * @returns {JSX.Element}
 */
function CollectionRail({ models }) {
    const sectionRef = useRef(null);
    const trackRef = useRef(null);
    const viewportRef = useRef(null);
    useHorizontalRail(sectionRef, trackRef, viewportRef);

    return <section id="collection" ref={sectionRef} className="shoe-collection-rail" aria-labelledby="collection-title">
        <div className="shoe-collection-rail__sticky">
            <div className="shoe-collection-rail__intro" data-reveal>
                <p className="shoe-eyebrow">one shoe, many lives</p>
                <h2 id="collection-title">Start with<br /><em>your silhouette.</em></h2>
                <p>Ten grounded forms for the commute, the weekend, and every plan in between.</p>
                <Link href="/sketch/shop" className="shoe-text-link">View all preset pairs <span aria-hidden="true">&rarr;</span></Link>
                <span className="shoe-collection-rail__hint" aria-hidden="true"><i />Scroll to move through the line</span>
            </div>
            <div ref={viewportRef} className="shoe-collection-rail__viewport">
                <div ref={trackRef} className="shoe-collection-rail__track">
                    {models.map((model, index) => <ProductCard key={model.slug} model={model} index={index} />)}
                    <Link href="/sketch/shop" className="shoe-collection-rail__end">
                        <span>All pairs</span>
                        <b>View the full collection <i aria-hidden="true">&rarr;</i></b>
                    </Link>
                </div>
            </div>
        </div>
    </section>;
}

/** Tagline yang muncul kata-per-kata saat masuk viewport.
 * 
 * @returns {JSX.Element}
 */
function TaglineReveal() {
    const ref = useRef(null);
    const [active, setActive] = useState(false);

    useEffect(() => {
        const el = ref.current;
        if (!el) return undefined;
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        if (reduced || typeof IntersectionObserver === 'undefined') {
            setActive(true);
            return undefined;
        }
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            setActive(true);
            observer.disconnect();
        }, { threshold: 0.35, rootMargin: '0px 0px -12% 0px' });
        observer.observe(el);
        return () => observer.disconnect();
    }, []);

    const words = TAGLINE.split(' ');
    return <section className={`shoe-tagline${active ? ' is-on' : ''}`} aria-label="SHOESHOP.ID promise" data-drift-scope>
        <span className="shoe-tagline__ghost" aria-hidden="true" data-drift="90" data-drift-axis="x">walk on</span>
        <div ref={ref} className="shoe-tagline__inner">
            <p className="shoe-eyebrow">the long walk</p>
            <p className="shoe-tagline__text">{words.map((word, index) => <span key={word + index} className="shoe-tagline__word" style={{ '--i': index }}>{word}{index < words.length - 1 ? ' ' : ''}</span>)}</p>
        </div>
    </section>;
}

/** Form newsletter dengan validasi email, honeypot anti-bot, dan feedback status.
 * 
 * @returns {JSX.Element}
 */
function Newsletter() {
    const [email, setEmail] = useState('');
    const [status, setStatus] = useState('idle');
    const [message, setMessage] = useState('');
    const [processing, setProcessing] = useState(false);
    const honeypot = useRef(null);

    const submit = async (event) => {
    // submit(): validasi email, kirim ke server (mode server), lalu tampilkan sukses atau error.
        event.preventDefault();
        const value = email.trim();

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            setStatus('error');
            setMessage('Enter a valid email, like name@domain.com.');
            return;
        }

        if (!isServerMode()) {
            setStatus('error');
            setMessage('Newsletter aktif saat situs dilayani server Laravel.');
            return;
        }

        setProcessing(true);
        const result = await submitJson('/newsletter', {
            email: value,
            source: 'homepage',
            website: honeypot.current?.value || '',
        });
        setProcessing(false);

        if (result.ok) {
            setStatus('success');
            setMessage(result.body?.message || 'You are on the list. Watch your inbox.');
            setEmail('');
            if (honeypot.current) honeypot.current.value = '';
            return;
        }

        setStatus('error');
        setMessage(result.body?.message || 'Gagal mendaftar. Coba lagi.');
    };

    const describedBy = status === 'error' ? 'newsletter-error newsletter-help' : 'newsletter-help';

    return <section className="shoe-newsletter" aria-labelledby="newsletter-title" data-drift-scope>
        <span className="shoe-newsletter__ghost" aria-hidden="true" data-drift="80" data-drift-axis="x">walk on</span>
        <div data-reveal>
            <p className="shoe-eyebrow">stay close to the craft</p>
            <h2 id="newsletter-title">Notes for<br /><em>the long walk.</em></h2>
        </div>
        <form noValidate onSubmit={submit} aria-describedby="newsletter-help" data-reveal>
            <label htmlFor="newsletter-email">Email address</label>
            <input ref={honeypot} type="text" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" style={{ position: 'absolute', left: '-9999px', width: 1, height: 1, opacity: 0 }} />
            <div>
                <input
                    id="newsletter-email"
                    name="email"
                    type="email"
                    inputMode="email"
                    autoComplete="email"
                    enterKeyHint="send"
                    placeholder="nama@email.com"
                    value={email}
                    onChange={(event) => { setEmail(event.target.value); if (status !== 'idle') { setStatus('idle'); setMessage(''); } }}
                    aria-invalid={status === 'error'}
                    aria-describedby={describedBy}
                    required
                />
                <button type="submit" disabled={processing} className="shoe-button shoe-button--primary">{processing ? 'Joining…' : 'Join the list'} <span aria-hidden="true">&rarr;</span></button>
            </div>
            {status === 'error' && <small id="newsletter-error" className="shoe-newsletter__error" role="alert">{message}</small>}
            {status === 'success' && <small className="shoe-newsletter__success" role="status" aria-live="polite">{message}</small>}
            <small id="newsletter-help">New releases, care notes, and the occasional workshop story. No noise.</small>
        </form>
    </section>;
}

const PROCESS_STEPS = [
    ['01', 'Material', 'Start with full-grain leather chosen for character, not just colour.'],
    ['02', 'Cutting', 'Each panel is cut to preserve the grain and shape of the final pair.'],
    ['03', 'Stitching', 'Upper, lining, and thread come together by hand in small batches.'],
    ['04', 'Soling', 'The sole is built for daily wear and designed to be replaced over time.'],
    ['05', 'Your pair', 'Checked, packed, and ready to become part of your everyday.'],
];

/** Section proses 'material ke sepatu': langkah berubah mengikuti scroll, dengan stage 3D/gambar.
 * 
 * @param {{images: Array}} props
 * @returns {JSX.Element}
 */
function FromMaterialToPair({ images }) {
    const sectionRef = useRef(null);
    const storyProgress = useRef(0);
    const [step, setStep] = useState(0);
    const [reducedMotion, setReducedMotion] = useState(false);
    const story3D = useStory3D();

    useEffect(() => {
    // Pantau preferensi reduced-motion untuk mematikan efek berat bila diminta pengguna.
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        const updatePreference = () => setReducedMotion(media.matches);
        updatePreference();
        media.addEventListener?.('change', updatePreference);
        return () => media.removeEventListener?.('change', updatePreference);
    }, []);

    useEffect(() => {
    // Petakan scroll ke langkah proses aktif (0..4) berbasis rAF agar hemat.
        let frame = 0;
        const update = () => {
            frame = 0;
            const section = sectionRef.current;
            if (!section) return;
            const scrollable = section.offsetHeight - window.innerHeight;
            const progress = scrollable > 0
                ? Math.max(0, Math.min(1, -section.getBoundingClientRect().top / scrollable))
                : 0;
            storyProgress.current = progress;
            const next = Math.min(PROCESS_STEPS.length - 1, Math.floor(progress * PROCESS_STEPS.length));
            setStep((current) => (current === next ? current : next));
        };
        const onScroll = () => {
            if (!frame) frame = window.requestAnimationFrame(update);
        };
        update();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
            if (frame) window.cancelAnimationFrame(frame);
        };
    }, []);

    const activeImage = images[step] || images[0];
    const progress = (step + 1) / PROCESS_STEPS.length;
    return <section ref={sectionRef} className="shoe-process-story" aria-labelledby="process-title" data-drift-scope>
        <span className="shoe-process-story__ghost" aria-hidden="true" data-drift="70">craft</span>
        <div className="shoe-process-story__visual">
            {story3D
                ? <div className="shoe-process__stage"><Suspense fallback={null}><HomeShoeScene variant="story" progressRef={storyProgress} /></Suspense></div>
                : activeImage && <div className="shoe-process__image"><img key={activeImage} src={activeImage} alt={`${PROCESS_STEPS[step][1]} stage of making a SHOESHOP.ID pair`} loading="lazy" decoding="async" /></div>}
            <span className="shoe-process__stamp">SHOESHOP.ID<br />MADE IN INDONESIA</span>
        </div>
        <div className="shoe-process-story__content">
            <div className="shoe-process__intro">
                <p className="shoe-eyebrow">made to be worn</p>
                <h2 id="process-title">From material<br /><em>to pair.</em></h2>
                <p>Five quiet steps behind a shoe made for everyday life.</p>
                <span className="shoe-process__progress" style={{ '--process-progress': `${progress * 100}%` }} aria-hidden="true"><i style={{ transform: `scaleX(${progress})` }} /></span>
            </div>
            <ol className="shoe-process__steps">
                {PROCESS_STEPS.map(([number, title, copy], index) => <li key={number} className={index === step ? 'is-active' : index < step ? 'is-done' : ''}><span>{number}</span><div><b>{title}</b><p>{copy}</p></div></li>)}
            </ol>
        </div>
    </section>;
}

/** Section best seller: menampilkan model unggulan dengan kartu produk.
 * 
 * @param {{models: Array}} props
 * @returns {JSX.Element}
 */
function BestSellers({ models }) {
    return <section className="shoe-section shoe-bestsellers" aria-labelledby="bestsellers-title">
        <div className="shoe-bestsellers__head" data-reveal>
            <div><p className="shoe-eyebrow">best sellers</p><h2 id="bestsellers-title">Most loved<br /><em>pairs.</em></h2></div>
            <p>The four silhouettes our customers keep coming back to, ready to wear or to make your own.</p>
        </div>
        <div className="shoe-bestsellers__rail" data-reveal>
            {models.map((model, index) => <ProductCard key={model.slug} model={model} index={index} aligned badge="Terlaris" />)}
        </div>
        <div className="shoe-bestsellers__foot" data-reveal>
            <Link href="/sketch/shop" className="shoe-button shoe-button--primary">View all bestsellers <span aria-hidden="true">&rarr;</span></Link>
        </div>
    </section>;
}

const GALLERY_ROW_SIZES = [5, 5, 5];

/** Galeri foto multi-baris dengan gerak horizontal berlawanan arah saat scroll.
 * 
 * @param {{models: Array}} props
 * @returns {JSX.Element|null}
 */
function ShoeGallery({ models }) {
    const sectionRef = useRef(null);
    const rowRefs = useRef([]);

    const images = useMemo(() => {
    // Susun kumpulan gambar unik dari semua model untuk isi galeri.
        const perModel = models.map((model) => [model.image, ...(model.gallery || [])].filter(Boolean));
        const longest = perModel.reduce((max, list) => Math.max(max, list.length), 0);
        const pool = [];
        const seen = new Set();
        for (let slot = 0; slot < longest; slot += 1) {
            perModel.forEach((list) => {
                const src = list[slot];
                if (src && !seen.has(src)) {
                    seen.add(src);
                    pool.push(src);
                }
            });
        }
        return pool;
    }, [models]);

    const rows = useMemo(() => {
    // Bagi gambar ke beberapa baris berukuran tetap untuk layout galeri.
        let cursor = 0;
        return GALLERY_ROW_SIZES.map((count) => {
            const row = [];
            for (let i = 0; i < count && images.length; i += 1) {
                row.push(images[cursor % images.length]);
                cursor += 1;
            }
            return row;
        });
    }, [images]);

    useEffect(() => {
    // Animasikan baris galeri: baris genap & ganjil bergerak berlawanan mengikuti progres scroll.
        const section = sectionRef.current;
        if (!section || !images.length) return undefined;

        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

        const apply = () => {
            const rect = section.getBoundingClientRect();
            const viewport = window.innerHeight;
            const progress = Math.min(1, Math.max(0, (viewport - rect.top) / (rect.height + viewport || 1)));

            rowRefs.current.forEach((row, index) => {
                if (!row) return;
                const overflow = Math.max(0, row.offsetWidth - window.innerWidth);
                const offset = reduced
                    ? -overflow / 2
                    : index % 2 === 0
                        ? -overflow + progress * overflow
                        : -progress * overflow;
                row.style.transform = `translate3d(${offset}px, 0, 0)`;
            });
        };

        let frame = 0;
        const schedule = () => {
            if (frame) return;
            frame = requestAnimationFrame(() => { frame = 0; apply(); });
        };

        apply();
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule);
        return () => {
            window.removeEventListener('scroll', schedule);
            window.removeEventListener('resize', schedule);
            if (frame) cancelAnimationFrame(frame);
        };
    }, [images]);

    if (!images.length) return null;

    return <section ref={sectionRef} className="shoe-gallery" aria-label="Gallery">
        <div className="shoe-gallery__rows">
            {rows.map((row, rowIndex) => (
                <div key={rowIndex} className="shoe-gallery__row" ref={(el) => { rowRefs.current[rowIndex] = el; }} aria-hidden="true">
                    {row.map((src, index) => (
                        <figure key={`${src}-${index}`} className="shoe-gallery__item">
                            <img src={src} alt="" loading="lazy" decoding="async" />
                        </figure>
                    ))}
                </div>
            ))}
        </div>
    </section>;
}

/** Landing page utama (versi 1).
 * 
 * @param {{models?: Array}} props
 * @returns {JSX.Element}
 */
export default function Home({ models = [] }) {
    const { t } = useLanguage();
    const pageRef = useSectionReveal();
    usePageParallax(pageRef);
    const heroProgress = useRef(0);
    const hero3D = useHome3D();
    const [sceneReady, setSceneReady] = useState(false);

    useEffect(() => {
    // Reset status scene siap saat dukungan 3D dimatikan.
        if (!hero3D) setSceneReady(false);
    }, [hero3D]);

    const handleSceneReady = useCallback(() => {
    // handleSceneReady(): tandai scene 3D siap dan umumkan via flag global + event.
        setSceneReady(true);
        window.__SHOESSHOP_HERO_READY__ = true;
        window.dispatchEvent(new Event('shoesshop:hero-ready'));
    }, []);

    useEffect(() => {
    // Sinkronkan tinggi header ke CSS variable --header-h (via ResizeObserver).
        const header = document.querySelector('.hm-header');
        if (!header) return undefined;
        const sync = () => {
            document.documentElement.style.setProperty('--header-h', `${Math.round(header.getBoundingClientRect().height)}px`);
        };
        sync();
        const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(sync) : null;
        observer?.observe(header);
        window.addEventListener('resize', sync);
        return () => {
            observer?.disconnect();
            window.removeEventListener('resize', sync);
        };
    }, []);

    const bestSellers = useMemo(() => {
    // Pilih model best seller berdasarkan daftar slug prioritas.
        const bySlug = new Map(models.map((model) => [model.slug, model]));
        return BESTSELLERS.map((slug) => bySlug.get(slug)).filter(Boolean);
    }, [models]);

    const processImages = useMemo(() => {
    // Pilih urutan gambar untuk section proses dari galeri model boots.
        const boot = models.find((model) => model.slug === 'boots') || models[0];
        if (!boot) return [];
        const g = boot.gallery || [];
        return [boot.image, g[0], g[2], g[4], g[3]].filter(Boolean);
    }, [models]);

    const boot = models.find((model) => model.slug === 'boots') || models[0];
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const ogImage = boot?.image ? `${origin}${boot.image}` : '';
    return <div ref={pageRef} className="shoe-landing hm-storefront">
        <Head title="SHOESHOP.ID | Built for your everyday">
            <meta name="description" content="Explore ready-to-wear leather shoes or build your own pair in the SHOESHOP.ID 3D studio." />
            <meta name="theme-color" content="#f3eee1" />
            <meta property="og:type" content="website" />
            <meta property="og:site_name" content="SHOESHOP.ID" />
            <meta property="og:title" content="SHOESHOP.ID | Built for your everyday" />
            <meta property="og:description" content="Explore ready-to-wear leather shoes or build your own pair in the SHOESHOP.ID 3D studio." />
            {ogImage && <meta property="og:image" content={ogImage} />}
            <meta name="twitter:card" content="summary_large_image" />
        </Head>
        <a className="shoe-skip" href="#storefront-main">Skip to content</a>
        <SiteHeader active="Home" />
        <main id="storefront-main" tabIndex={-1}>
            <HeroJourney boot={boot} t={t} hero3D={hero3D} sceneReady={sceneReady} onReady={handleSceneReady} progressRef={heroProgress} />

            <div className="hm-marquee-band" aria-label="SHOESHOP.ID values">
                <Marquee items={PROOF} />
            </div>

            <ShoeGallery models={models} />
            <FromMaterialToPair images={processImages} />
            <CollectionRail models={models} />
            <BestSellers models={bestSellers} />

            <section className="shoe-studio" aria-labelledby="studio-title" data-drift-scope>
                <div className="shoe-studio__rings" aria-hidden="true">
                    <span data-drift="70" />
                    <span data-drift="-50" />
                </div>
                <div className="shoe-studio__title" data-reveal>
                    <p className="shoe-eyebrow">try before it takes shape</p>
                    <h2 id="studio-title">Your pair,<br /><em>in 3D.</em></h2>
                    <p>Choose a silhouette first. The interactive model opens only inside the Custom Studio, once you are ready to make it yours.</p>
                    <Link href="/sketch/custom" className="shoe-button shoe-button--primary">Choose a model <span aria-hidden="true">&rarr;</span></Link>
                </div>
                <ParallaxImage speed={.07} zoom={.1} className="shoe-studio__stage shoe-media" src={boot?.gallery?.[0] || boot?.image || '/assets/images/opt/boots/front-side.webp'} alt={`Front view of ${boot?.name || 'leather boots'}`} />
            </section>

            <section className="shoe-editorial" aria-label="Stories and customer note" data-drift-scope>
                <span className="shoe-editorial__ghost" aria-hidden="true" data-drift="60">“</span>
                <div className="shoe-editorial__quote" data-reveal>
                    <p className="shoe-eyebrow">a note from the workshop</p>
                    <blockquote>“Handcrafted, not mass-produced.”</blockquote>
                    <cite>Made in Indonesia, designed for the everyday.</cite>
                </div>
                <div className="shoe-journal" data-reveal>
                    <p className="shoe-eyebrow">journal / field notes</p>
                    <Link href="/sketch/our-story"><span>01</span><b>How a shoe earns its patina</b><i>&rarr;</i></Link>
                    <Link href="/sketch/sizing"><span>02</span><b>Finding your fit without a fitting room</b><i>&rarr;</i></Link>
                    <Link href="/sketch/our-story"><span>03</span><b>Five stages behind every pair</b><i>&rarr;</i></Link>
                </div>
            </section>

            <TaglineReveal />

            <section className="shoe-final" aria-labelledby="final-title" data-drift-scope>
                <span className="shoe-final__ghost" aria-hidden="true" data-drift="70" data-drift-axis="x">walk</span>
                <ShoeMark className="shoe-final__mark" />
                <div data-reveal>
                    <p className="shoe-eyebrow">your next pair starts here</p>
                    <h2 id="final-title">Make every<br /><em>step yours.</em></h2>
                    <Link href="/sketch/custom" className="shoe-button shoe-button--primary">Build in 3D <span aria-hidden="true">&rarr;</span></Link>
                    <p className="shoe-reassurance">See your choices and final price before checkout</p>
                </div>
            </section>
        </main>
        <SiteFooter />
    </div>;
}
