/** resources/js/Pages/Sketch/HomeV2.jsx
 * Landing page alternatif (versi 2): stage 3D sinematik scroll-driven untuk memilih siluet, plus section craft, koleksi, dan FAQ.
 */
import { Head, Link } from '@inertiajs/react';
import { lazy, Suspense, useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import '../../../css/home-v2.css';
import { Footer as SiteFooter, Header as SiteHeader, fmt } from '../../Components/Sketch/SketchLayout';
import { ELEMENTS, MODEL_ELEMENTS } from '../../static/catalog';

const HomeV2Stage = lazy(() => import('../../Components/Sketch/HomeV2Stage'));
// Stage 3D sinematik di-lazy-load agar halaman awal tetap ringan.

const ACCENTS = {
// Warna aksen per model untuk tema dinamis stage.
    boots: '#a9764a',
    chelsea: '#8e9aab',
    derby: '#ab7b4e',
    pantofel: '#a19a8e',
    docmart: '#8f6e56',
    loafers: '#b07c47',
    'low-derby': '#a98d6d',
    'moc-toe': '#b38f57',
    'moc-toe-oxford': '#938d84',
    'monkey-boots': '#b0864e',
};

const PROOF = ['Full grain leather', 'Goodyear welted', 'Handmade in Indonesia', 'Re solable'];

const IMAGES = {
// Override path gambar per slug model untuk tampilan homepage.
    boots: '/assets/images/opt/boots/out-side.webp',
    chelsea: '/assets/images/opt/chelsea-boots/out-side.webp',
    docmart: '/assets/images/opt/docmart/out-side.webp',
    loafers: '/assets/images/opt/loafers/out-side.webp',
    pantofel: '/assets/images/opt/pantofel/out-side.webp',
};

const imageFor = (model) => IMAGES[model.slug] || model.image;
// Ambil gambar model: pakai override bila ada, kalau tidak dari data model.

const TYPE_LABEL = { casual: 'Daily casual', formal: 'Smart formal' };

const priceRange = (model) => {
// Hitung rentang harga (base s/d base + total upgrade maksimum per elemen).
    const addOn = (MODEL_ELEMENTS[model.slug] || []).reduce((sum, slug) => {
        const element = ELEMENTS.find((item) => item.slug === slug);
        const max = Math.max(0, ...(element?.defaults || []).map((entry) => Number(entry.p) || 0));
        return sum + max;
    }, 0);

    return [model.price, model.price + addOn];
};

const DETAILS = [
    {
        n: '01',
        kicker: 'the upper',
        title: 'Grain that ages with you.',
        body: 'Every panel is cut so the leather keeps its character, softening into a patina that is only yours.',
        points: ['Full grain hide', 'Aniline finished', 'Cuts for character'],
        image: '/assets/images/opt/boots/front-side.webp',
        alt: 'Full grain leather upper of the SHOESHOP.ID boots',
    },
    {
        n: '02',
        kicker: 'the welt',
        title: 'Stitched to outlast trends.',
        body: 'A stitched welt joins upper and sole without glue, so the pair can be opened, repaired, and worn again.',
        points: ['Goodyear welted', 'Hand stitched', 'Repairable build'],
        image: '/assets/images/opt/chelsea-boots/front-side.webp',
        alt: 'Chelsea boots with a stitched welt',
    },
    {
        n: '03',
        kicker: 'the sole',
        title: 'Made to keep walking on.',
        body: 'When the sole wears thin, it is replaced rather than thrown away. One pair, many seasons.',
        points: ['Re solable', 'Dense rubber outsole', 'Ready for years'],
        image: '/assets/images/opt/boots/down-side.webp',
        alt: 'Outsole detail of the SHOESHOP.ID boots',
    },
];

const FAQ = [
    {
        q: 'How long does a made to order pair take?',
        a: 'Production starts after the down payment and usually runs about seven working days. You will get a status update at each stage from cutting to packing.',
    },
    {
        q: 'How do I know my size without a fitting room?',
        a: 'Use the size guide to measure your foot at the end of the day, then match it to the chart. If you fall between two sizes, take the larger one for daily socks.',
    },
    {
        q: 'Can I customise the leather and details?',
        a: 'Yes. Open the 3D studio, pick a silhouette, then choose the upper leather, stitching, outsole, and hardware. The price updates as you build.',
    },
    {
        q: 'What payment options are available?',
        a: 'Checkout supports a half down payment to start production and a settlement before shipping, paid through QRIS or virtual account.',
    },
    {
        q: 'What if the fit is not right?',
        a: 'Contact us within three days of delivery with an unboxing video. We will advise on an exchange or a repair, depending on the condition of the pair.',
    },
    {
        q: 'Can a worn pair be repaired?',
        a: 'A Goodyear welted pair can be opened and re soled. Send it back to the workshop and we will quote the repair before any work begins.',
    },
];

/** Hook penentu kelayakan render scene 3D (desktop, reduced-motion, save-data, WebGL).
 * 
 * @returns {boolean}
 */
function useScene3D() {
    const [enabled, setEnabled] = useState(false);

    useEffect(() => {
        const desktop = window.matchMedia('(min-width: 1024px)');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        const saveData = navigator.connection?.saveData === true;

        const canRenderWebGL = () => {
            try {
                const canvas = document.createElement('canvas');
                return Boolean(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
            } catch {
                return false;
            }
        };

        let timer = 0;
        const update = () => setEnabled(desktop.matches && !reduced.matches && !saveData && canRenderWebGL());
        timer = window.setTimeout(update, 250);
        desktop.addEventListener?.('change', update);
        reduced.addEventListener?.('change', update);

        return () => {
            window.clearTimeout(timer);
            desktop.removeEventListener?.('change', update);
            reduced.removeEventListener?.('change', update);
        };
    }, []);

    return enabled;
}

/** Pita 'proof' berisi klaim kualitas yang berulang (dekoratif).
 * 
 * @returns {JSX.Element}
 */
function ProofBand() {
    const items = [...PROOF, ...PROOF, ...PROOF];
    return <div className="hv2-band" aria-hidden="true">
        <div className="hv2-band__track">
            {items.map((item, index) => <span key={`${item}-${index}`}>{item}<i /></span>)}
        </div>
    </div>;
}

/** Section craft: tiga detail konstruksi (upper, welt, sole) berselang-seling.
 * 
 * @returns {JSX.Element}
 */
function CraftSection() {
    return <section className="hv2-craft" aria-labelledby="hv2-craft-title">
        <div className="hv2-section__head">
            <p className="hv2-eyebrow">made to be worn</p>
            <h2 id="hv2-craft-title" className="hv2-display">Built in layers.<br /><em>Made to last.</em></h2>
            <p className="hv2-lead">Three decisions behind every pair: the hide we cut, the welt we stitch, and the sole we can replace.</p>
        </div>

        {DETAILS.map((detail, index) => <article key={detail.n} className={`hv2-detail${index % 2 ? ' is-reverse' : ''}`}>
            <div className="hv2-detail__copy">
                <span className="hv2-detail__num">{detail.n}</span>
                <p className="hv2-eyebrow">{detail.kicker}</p>
                <h3 className="hv2-display">{detail.title}</h3>
                <p>{detail.body}</p>
                <ul>
                    {detail.points.map((point) => <li key={point}>{point}</li>)}
                </ul>
            </div>
            <figure className="hv2-detail__media">
                <img src={detail.image} alt={detail.alt} loading="lazy" decoding="async" />
                <figcaption><span>{detail.kicker}</span><b>{detail.n} / 03</b></figcaption>
            </figure>
        </article>)}
    </section>;
}

/** Grid koleksi seluruh model dengan tautan detail/kustom.
 * 
 * @param {{models: Array}} props
 * @returns {JSX.Element}
 */
function CollectionGrid({ models }) {
    return <section className="hv2-collection" aria-labelledby="hv2-collection-title">
        <div className="hv2-section__head">
            <p className="hv2-eyebrow">the collection</p>
            <h2 id="hv2-collection-title" className="hv2-display">Ten grounded<br /><em>silhouettes.</em></h2>
            <p className="hv2-lead">Ready to wear as they are, or open any pair in the 3D studio and make it yours.</p>
        </div>
        <div className="hv2-grid">
            {models.map((model, index) => <Link key={model.slug} href={`/sketch/shop/${model.slug}`} className="hv2-card">
                <div className="hv2-card__media">
                    <img src={imageFor(model)} alt={model.name} loading="lazy" decoding="async" />
                    <span className="hv2-card__index">{String(index + 1).padStart(2, '0')}</span>
                </div>
                <div className="hv2-card__copy">
                    <p>{model.type === 'casual' ? 'Daily casual' : 'Smart formal'}</p>
                    <h3>{model.name}</h3>
                    <span>{fmt(model.price)}</span>
                </div>
            </Link>)}
        </div>
    </section>;
}

/** Section FAQ berbasis <details> untuk pertanyaan umum.
 * 
 * @returns {JSX.Element}
 */
function FaqSection() {
    return <section className="hv2-faq" aria-labelledby="hv2-faq-title">
        <div className="hv2-faq__intro">
            <p className="hv2-eyebrow">before you order</p>
            <h2 id="hv2-faq-title" className="hv2-display">Frequently asked<br /><em>questions.</em></h2>
            <p className="hv2-lead">Still unsure about something? Message the workshop and a person will answer, not a bot.</p>
            <Link href="/sketch/our-story" className="hv2-textlink">Read our story <span aria-hidden="true">&rarr;</span></Link>
        </div>
        <div className="hv2-faq__list">
            {FAQ.map((item, index) => <details key={item.q} className="hv2-faq__item">
                <summary>
                    <span className="hv2-faq__num">{String(index + 1).padStart(2, '0')}</span>
                    <b>{item.q}</b>
                    <i className="fas fa-plus" aria-hidden="true" />
                </summary>
                <p>{item.a}</p>
            </details>)}
        </div>
    </section>;
}

/** Landing page alternatif (versi 2) dengan stage 3D scroll-driven.
 * 
 * @param {{models?: Array}} props
 * @returns {JSX.Element|null}
 */
export default function HomeV2({ models = [] }) {
    const sectionRef = useRef(null);
    const primedRef = useRef(false);
    const count = models.length;
    const startIndex = count > 1 ? Math.floor((count - 1) / 2) : 0;
    const denom = Math.max(1, count - 1);
    const progressRef = useRef(count > 1 ? startIndex / denom : 0);
    const [active, setActive] = useState(startIndex);
    const [ready, setReady] = useState(false);
    const scene3d = useScene3D();

    const current = models[active] || models[0];
    const accent = ACCENTS[current?.slug] || '#8a5a34';

    useEffect(() => {
    // Set warna latar halaman ini sementara, kembalikan saat komponen dilepas.
        const html = document.documentElement;
        const body = document.body;
        const previous = { html: html.style.backgroundColor, body: body.style.backgroundColor };
        html.style.backgroundColor = '#f6f1e7';
        body.style.backgroundColor = '#f6f1e7';
        return () => {
            html.style.backgroundColor = previous.html;
            body.style.backgroundColor = previous.body;
        };
    }, []);

    useEffect(() => {
    // Sinkronkan tinggi header ke CSS variable --hv2-header-h.
        const header = document.querySelector('.hm-header');
        if (!header) return undefined;
        const sync = () => {
            document.documentElement.style.setProperty('--hv2-header-h', `${Math.round(header.getBoundingClientRect().height)}px`);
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

    useLayoutEffect(() => {
    // Saat mount: scroll ke posisi progres tengah agar model awal terlihat seimbang.
        const section = sectionRef.current;
        if (!section || count < 2) {
            primedRef.current = true;
            return undefined;
        }

        const targetProgress = startIndex / denom;
        let raf = 0;
        let tries = 0;

        const apply = () => {
            if (document.documentElement.scrollHeight - document.documentElement.clientHeight < 1) return false;
            const top = section.getBoundingClientRect().top + window.scrollY;
            const travel = Math.max(1, section.offsetHeight - window.innerHeight);
            window.scrollTo({ top: top + targetProgress * travel, behavior: 'instant' });
            return true;
        };

        const tick = () => {
            tries += 1;
            if (apply() || tries > 180) {
                primedRef.current = true;
                return;
            }
            raf = window.requestAnimationFrame(tick);
        };

        if (!apply()) raf = window.requestAnimationFrame(tick);
        else primedRef.current = true;

        return () => {
            if (raf) window.cancelAnimationFrame(raf);
        };
    }, [count, startIndex, denom]);

    useEffect(() => {
    // Bila 3D tidak dipakai, langsung tandai siap (tanpa loader).
        if (!scene3d) setReady(true);
    }, [scene3d]);

    useEffect(() => {
    // Batas waktu 12 dtk: paksa 'siap' agar loader tidak menggantung bila scene gagal.
        if (!scene3d || ready) return undefined;
        const timer = window.setTimeout(() => setReady(true), 12000);
        return () => window.clearTimeout(timer);
    }, [scene3d, ready]);

    useEffect(() => {
    // Petakan scroll ke indeks model aktif (rAF) selama section stage terlihat.
        const section = sectionRef.current;
        if (!section || count < 2) return undefined;

        let frame = 0;
        const update = () => {
            frame = 0;
            if (!primedRef.current) return;
            const rect = section.getBoundingClientRect();
            const travel = Math.max(1, section.offsetHeight - window.innerHeight);
            const progress = Math.max(0, Math.min(1, -rect.top / travel));
            progressRef.current = progress;
            const next = Math.round(progress * (count - 1));
            setActive((value) => (value === next ? value : next));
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
    }, [count]);

    const goTo = useCallback((index) => {
    // goTo(index): scroll ke posisi progres yang mewakili model tertentu.
        const section = sectionRef.current;
        if (!section || count < 2) return;
        const next = Math.max(0, Math.min(count - 1, index));
        const top = section.getBoundingClientRect().top + window.scrollY;
        const travel = section.offsetHeight - window.innerHeight;
        window.scrollTo({ top: top + (next / (count - 1)) * travel, behavior: 'smooth' });
    }, [count]);

    const step = useCallback((direction) => goTo(active + direction), [active, goTo]);
    // step(): pindah model ke tetangga; handlePick(): pilih model lewat stage 3D.

    const handlePick = useCallback((index) => goTo(index), [goTo]);

    const handleReady = useCallback(() => setReady(true), []);

    const onKeyDown = useCallback((event) => {
    // Navigasi keyboard kiri/kanan untuk mengganti siluet saat fokus di stage.
        if (event.target !== event.currentTarget) return;
        if (event.key === 'ArrowRight') { event.preventDefault(); step(1); }
        if (event.key === 'ArrowLeft') { event.preventDefault(); step(-1); }
    }, [step]);

    const progress = count > 1 ? (active / (count - 1)) * 100 : 100;

    if (!current) return null;

    const [minPrice, maxPrice] = priceRange(current);
    const colors = current.color_variants || [];

    return <div className="hv2 hm-storefront" style={{ '--hv2-accent': accent }}>
        <Head title="SHOESHOP.ID | Homepage V2">
            <meta name="description" content="A cinematic look at the SHOESHOP.ID collection. Choose a silhouette, see it in 3D, then order or build your own pair." />
            <meta name="theme-color" content="#f6f1e7" />
            <meta property="og:type" content="website" />
            <meta property="og:site_name" content="SHOESHOP.ID" />
            <meta property="og:title" content="SHOESHOP.ID | Homepage V2" />
            <meta property="og:description" content="A cinematic look at the SHOESHOP.ID collection. Choose a silhouette, see it in 3D, then order or build your own pair." />
            <meta property="og:image" content={imageFor(current)} />
            <meta name="twitter:card" content="summary_large_image" />
        </Head>
        <a className="hv2-skip" href="#storefront-main">Skip to content</a>
        <SiteHeader active="HomeV2" />

        <main id="storefront-main" tabIndex={-1}>
            <section
                ref={sectionRef}
                className="hv2-stage"
                style={{ '--hv2-count': count }}
                tabIndex={0}
                onKeyDown={onKeyDown}
                aria-label="Featured collection"
            >
                <div className="hv2-stage__sticky">
                    <div className="hv2-stage__glow" aria-hidden="true" />
                    <div className="hv2-stage__vignette" aria-hidden="true" />

                    <div className="hv2-stage__body">
                        {scene3d
                            ? <Suspense fallback={null}>
                                <HomeV2Stage models={models} progressRef={progressRef} accent={accent} onReady={handleReady} onPick={handlePick} />
                            </Suspense>
                            : <div className="hv2-fallback" aria-hidden="true">
                                <img key={current.slug} src={imageFor(current)} alt="" />
                            </div>}

                        {scene3d && !ready && <div className="hv2-stage__loader" role="status" aria-live="polite">
                            <span>SHOESHOP.ID</span>
                            <i />
                        </div>}
                    </div>

                    <div className="hv2-stage__top">
                        <span className="hv2-mono">Choose your silhouette</span>
                        <Link href="/sketch/custom" className="hv2-pill">Design your pair <span aria-hidden="true">&nearr;</span></Link>
                    </div>

                    <nav className="hv2-rail" aria-label="Choose a silhouette">
                        {models.map((model, index) => <button
                            key={model.slug}
                            type="button"
                            className={index === active ? 'is-active' : ''}
                            onClick={() => goTo(index)}
                            aria-current={index === active ? 'true' : undefined}
                        >
                            <span>{String(index + 1).padStart(2, '0')}</span>
                            <b>{model.name}</b>
                        </button>)}
                    </nav>

                    <div className="hv2-side" aria-hidden="true">
                        <span className="hv2-side__line" />
                        <span className="hv2-side__label">scroll</span>
                    </div>

                    <div className="hv2-stage__bottom">
                        <div className="hv2-controls">
                            <div className="hv2-progress" aria-hidden="true">
                                <span className="hv2-progress__track">
                                    <i style={{ transform: `scaleX(${Math.max(0.02, progress / 100)})` }} />
                                </span>
                                <span className="hv2-progress__caption">
                                    <span>Scroll or click to explore</span>
                                    <b>{String(active + 1).padStart(2, '0')} / {String(count).padStart(2, '0')}</b>
                                </span>
                            </div>
                            <div className="hv2-arrows">
                                <button type="button" onClick={() => step(-1)} disabled={active === 0} aria-label="Previous silhouette"><i className="fas fa-arrow-left" /></button>
                                <button type="button" onClick={() => step(1)} disabled={active === count - 1} aria-label="Next silhouette"><i className="fas fa-arrow-right" /></button>
                            </div>
                        </div>

                        <article className="hv2-details" aria-live="polite" aria-atomic="true">
                            <div className="hv2-details__intro">
                                <p className="hv2-eyebrow">
                                    {String(active + 1).padStart(2, '0')} · {TYPE_LABEL[current.type] || 'Collection'}
                                </p>
                                <h1 key={current.slug} className="hv2-details__name">{current.name}</h1>
                            </div>

                            <div className="hv2-details__info" key={current.slug}>
                                <p className="hv2-details__desc">{current.desc}</p>
                                <dl className="hv2-specs">
                                    <div className="hv2-specs__item">
                                        <dt>Range harga</dt>
                                        <dd>{fmt(minPrice)}{maxPrice > minPrice ? ` – ${fmt(maxPrice)}` : ''}</dd>
                                    </div>
                                    {colors.length > 0 && <div className="hv2-specs__item hv2-specs__item--colors">
                                        <dt>Warna</dt>
                                        <dd>
                                            <ul className="hv2-swatches">
                                                {colors.map((color) => <li key={color.name}>
                                                    <i style={{ background: color.hex }} aria-hidden="true" />
                                                    {color.name}
                                                </li>)}
                                            </ul>
                                        </dd>
                                    </div>}
                                </dl>
                            </div>

                            <div className="hv2-details__actions">
                                <Link href={`/sketch/shop/${current.slug}`} className="hv2-textlink">Lihat produk <span aria-hidden="true">&rarr;</span></Link>
                                <Link href={`/sketch/custom/${current.slug}`} className="hv2-textlink">Custom 3D <span aria-hidden="true">&rarr;</span></Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <ProofBand />

            <CraftSection />
            <CollectionGrid models={models} />
            <FaqSection />

            <section className="hv2-final" aria-labelledby="hv2-final-title">
                <p className="hv2-eyebrow">your next pair starts here</p>
                <h2 id="hv2-final-title" className="hv2-display">Make every<br /><em>step yours.</em></h2>
                <div className="hv2-final__actions">
                    <Link href="/sketch/custom" className="hv2-button">Build in 3D <span aria-hidden="true">&rarr;</span></Link>
                    <Link href="/sketch/shop" className="hv2-button hv2-button--ghost">Shop the collection</Link>
                </div>
                <p className="hv2-final__note">See your choices and the final price before checkout.</p>
            </section>
        </main>

        <SiteFooter />
    </div>;
}
