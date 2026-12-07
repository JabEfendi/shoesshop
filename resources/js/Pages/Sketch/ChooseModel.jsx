/** resources/js/Pages/Sketch/ChooseModel.jsx
 * Halaman pemilihan base model (langkah 1 dari 6): reel sinematik + filter gaya untuk memilih siluet yang akan dikustomisasi.
 */
import { lazy, Suspense, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import ReelCarousel from '../../Components/Sketch/ReelCarousel';
import { Reveal, useParallax } from '../../Components/Parallax/index.jsx';
import { useQueryState } from '../../lib/useQueryState';
import '../../../css/custom-reel.css';

const ReelStage = lazy(() => import('../../Components/Sketch/ReelStage'));

const FILTERS = [
// Filter gaya yang tersedia untuk menyaring daftar model.
    ['all', 'Semua model'],
    ['casual', 'Daily casual'],
    ['formal', 'Smart & formal'],
];

const GHOST_BY_STYLE = { all: 'Siluet', casual: 'Kasual', formal: 'Formal' };
// Label 'ghost' dekoratif di hero sesuai gaya terpilih.

const modelCode = (index) => `Model ${String(index + 1).padStart(2, '0')}`;
// Format kode model (mis. 'Model 01') dan label tipe casual/formal.
const typeLabel = (type) => (type === 'formal' ? 'Formal' : 'Casual');

const HOOK_BY_TYPE = {
// Teks hook & cerita singkat per tipe model untuk dipamerkan di detail.
    casual: 'Untuk hari yang tidak butuh alasan.',
    formal: 'Untuk ruang yang menuntut kerapian.',
};
const STORY_BY_TYPE = {
    casual: 'Dibuat dari bentuk yang siap menemani jalan santai: kuliah, jalan sore, sampai kopi larut malam. Detailnya nanti kamu yang tentukan.',
    formal: 'Siluet yang berdiri rapi di ruang kerja dan acara resmi, tanpa terasa kaku saat dipakai seharian. Semua detail bisa kamu sesuaikan.',
};
const LEAD_NOTE = 'Produksi dibuka setelah DP · +/- 7 hari kerja';
// Catatan lead time produksi yang ditampilkan di bawah aksi.

/** Definisi filter SVG 'gooey' untuk efek judul cair (dekoratif).
 * 
 * @returns {JSX.Element}
 */
function GooDefs() {
    return (
        <svg className="reel-goo-defs" aria-hidden="true" focusable="false">
            <defs>
                <filter id="reel-goo" x="-20%" y="-30%" width="140%" height="160%" colorInterpolationFilters="sRGB">
                    <feGaussianBlur in="SourceGraphic" stdDeviation="2.4" result="blur" />
                    <feColorMatrix
                        in="blur"
                        mode="matrix"
                        values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 20 -8"
                        result="goo"
                    />
                    <feBlend in="SourceGraphic" in2="goo" mode="normal" />
                </filter>
            </defs>
        </svg>
    );
}

/** Halaman pilih model (langkah 1 dari 6).
 * Reel carousel + filter gaya; memilih siluet untuk masuk ke studio kustomisasi.
 * 
 * @param {{models?: Array}} props
 * @returns {JSX.Element}
 */
export default function ChooseModel({ models = [] }) {
    const pageRef = useRef(null);
    const heroRef = useRef(null);

    const [style, setStyle] = useQueryState('gaya', 'all');
    const [selected, setSelected] = useState(0);
    const [lit, setLit] = useState(false);
    const [stageOn, setStageOn] = useState(true);

    const visible = useMemo(
        () => models.filter((model) => style === 'all' || model.type === style),
        [models, style]
    );

    useEffect(() => {
    // Reset pilihan ke model pertama saat filter gaya berubah.
        setSelected(0);
    }, [style]);

    useEffect(() => {
    // Jaga indeks terpilih tetap valid saat jumlah model terlihat berubah.
        setSelected((current) => (visible.length ? Math.min(current, visible.length - 1) : 0));
    }, [visible.length]);

    useEffect(() => {
    // Tandai halaman 'siap' di frame berikutnya untuk memicu animasi masuk.
        const id = window.requestAnimationFrame(() => setLit(true));
        return () => window.cancelAnimationFrame(id);
    }, []);

    useEffect(() => {
    // Aktifkan/nonaktifkan stage 3D berdasarkan visibilitas hero (IntersectionObserver).
        const wrap = heroRef.current;
        if (!wrap || typeof IntersectionObserver === 'undefined') return undefined;
        const io = new IntersectionObserver(([entry]) => setStageOn(entry.isIntersecting), {
            rootMargin: '0px',
            threshold: 0,
        });
        io.observe(wrap);
        return () => io.disconnect();
    }, []);

    const safeIndex = visible.length ? Math.min(selected, visible.length - 1) : 0;
    const activeModel = visible[safeIndex] || models[0] || null;
    const activeIndex = activeModel ? models.findIndex((model) => model.slug === activeModel.slug) : 0;
    const activeImage = activeModel ? activeModel.image : null;
    const ghostLabel = GHOST_BY_STYLE[style] || 'Siluet';

    const select = useCallback((index) => setSelected(index), []);
    // select/step: pilih model per indeks atau geser melingkar (prev/next) di reel.
    const step = useCallback((delta) => {
        if (!visible.length) return;
        setSelected((value) => (value + delta + visible.length) % visible.length);
    }, [visible.length]);

    const codeFor = useCallback(
    // codeFor(): ambil kode model berdasarkan slug dari daftar model asli.
        (model) => modelCode(models.findIndex((item) => item.slug === model.slug)),
        [models]
    );

    const ghostRef = useParallax(0.05, { max: 60 });
    // Ref parallax untuk lapisan dekoratif (ghost, word, dan dua layer gambar).
    const wordRef = useParallax(0.18, { max: 120, axis: 'x' });
    const layerARef = useParallax(0.22, { max: 110 });
    const layerBRef = useParallax(-0.16, { max: 90 });

    return (
        <SketchLayout
            title="Pilih Model — Custom SHOESHOP.ID"
            active="3D Custom"
            breadcrumb={[{ label: 'Home', href: '/sketch/home', done: true }, { label: 'Pilih Model', active: true }, { label: 'Pilih Detail' }, { label: 'Review' }, { label: 'Ukuran' }, { label: 'Checkout' }]}
        >
            <Head title="Pilih Model — Custom SHOESHOP.ID" />

            <div ref={pageRef} className={`reel-page${lit ? ' is-lit' : ''}${stageOn ? '' : ' is-stage-off'}`}>
                <GooDefs />

                <div className="reel-cine__stage">
                    <Suspense fallback={null}>
                        <ReelStage src={activeImage} active={stageOn && lit} />
                    </Suspense>
                </div>
                <div className="reel-cine__veil" aria-hidden="true" />
                <div className="reel-film" aria-hidden="true" />

                <div className="reel-cine-wrap">
                    {/* ---------- HERO ---------- */}
                    <section className="reel-hero" aria-labelledby="reel-title" ref={heroRef}>
                        <span ref={ghostRef} className="reel-hero__ghost" aria-hidden="true">{ghostLabel}</span>
                        <div className="reel-hero__inner">
                            <span className="reel-eyebrow">Customizer · Langkah 1 dari 6</span>
                            <h1 id="reel-title" className="reel-hero__title">
                                <span className="reel-hero__line"><span>Sepuluh Dunia,</span></span>
                                <span className="reel-hero__line"><em className="reel-goo">Satu Karakter</em></span>
                            </h1>
                            <p className="reel-hero__lead">Mulai dari bentuk. Jadikan milikmu.</p>
                            <div className="reel-hero__meta">
                                <div><span>Base model</span><b>{models.length} siluet</b></div>
                                <div><span>Langkah</span><b>1 dari 6</b></div>
                                <div><span>Kustomisasi</span><b>Sampai 8 detail</b></div>
                            </div>
                            <a href="#reel-stage" className="reel-cue">
                                Telusuri reel <i className="fas fa-arrow-down" aria-hidden="true" />
                            </a>
                        </div>
                    </section>

                    {/* ---------- REEL ---------- */}
                    <section id="reel-stage" className="reel-reel" aria-labelledby="reel-heading">
                        <div className="reel-reel__inner">
                            <header className="reel-reel__head">
                                <span className="reel-kicker">Koleksi base model</span>
                                <h2 id="reel-heading">Pilih siluet, lalu tentukan detailnya.</h2>
                                <p>Geser reel seperti memilih film, ketuk satu frame untuk menjadikannya model kustomisasimu. Filter tetap bekerja pada reel ini.</p>
                            </header>

                            <div className="reel-reel__bar">
                                <div className="reel-filters" role="group" aria-label="Gaya model">
                                    {FILTERS.map(([value, label]) => (
                                        <button
                                            key={value}
                                            type="button"
                                            aria-pressed={style === value}
                                            onClick={() => setStyle(value)}
                                        >
                                            {label}
                                        </button>
                                    ))}
                                </div>
                                <div className="reel-reel__nav">
                                    <button type="button" aria-label="Model sebelumnya" onClick={() => step(-1)}>
                                        <i className="fas fa-chevron-left" aria-hidden="true" />
                                    </button>
                                    <span className="reel-reel__count">
                                        {String(safeIndex + 1).padStart(2, '0')}
                                        <i>/</i>
                                        {String(visible.length).padStart(2, '0')}
                                    </span>
                                    <button type="button" aria-label="Model berikutnya" onClick={() => step(1)}>
                                        <i className="fas fa-chevron-right" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>

                            <ReelCarousel
                                models={visible}
                                activeIndex={safeIndex}
                                onSelect={select}
                                onStep={step}
                                codeFor={codeFor}
                            />

                            {activeModel && (
                                <div className="reel-detail">
                                    <div className="reel-detail__copy">
                                        <div className="reel-detail__code">
                                            <b>{modelCode(activeIndex)}</b>
                                            <span>{typeLabel(activeModel.type)}</span>
                                        </div>
                                        <h3 className="reel-detail__name">{activeModel.name}</h3>
                                        <p className="reel-detail__hook">{HOOK_BY_TYPE[activeModel.type] || HOOK_BY_TYPE.casual}</p>
                                        <p className="reel-detail__story">
                                            {activeModel.desc}. {STORY_BY_TYPE[activeModel.type] || STORY_BY_TYPE.casual}
                                        </p>
                                    </div>

                                    <dl className="reel-detail__meta">
                                        <div><dt>Base price</dt><dd>{fmt(activeModel.price)}</dd></div>
                                        <div><dt>Berat</dt><dd>{activeModel.weight} g</dd></div>
                                        <div><dt>Gaya</dt><dd>{typeLabel(activeModel.type)}</dd></div>
                                    </dl>

                                    <div className="reel-detail__actions">
                                        <Link href={`/sketch/custom/${activeModel.slug}`} className="reel-btn reel-btn--solid">
                                            Pilih &amp; kustomisasi <i className="fas fa-arrow-right" aria-hidden="true" />
                                        </Link>
                                        <button type="button" className="reel-btn" onClick={() => step(1)}>
                                            Model berikutnya <i className="fas fa-arrow-right" aria-hidden="true" />
                                        </button>
                                        <p className="reel-detail__lead">{LEAD_NOTE}</p>
                                    </div>
                                </div>
                            )}
                        </div>
                    </section>
                </div>

                {/* ---------- PARALLAX BAND ---------- */}
                <section className="reel-band" aria-label="Catatan kustomisasi">
                    <span ref={wordRef} className="reel-band__word" aria-hidden="true">siluet</span>
                    <div className="reel-band__layers" aria-hidden="true">
                        <span ref={layerARef} className="reel-band__layer reel-band__layer--a">
                            {models[1] && <img src={models[1].image} alt="" loading="lazy" decoding="async" />}
                        </span>
                        <span ref={layerBRef} className="reel-band__layer reel-band__layer--b">
                            {models[0] && <img src={models[0].image} alt="" loading="lazy" decoding="async" />}
                        </span>
                    </div>
                    <div className="reel-band__copy">
                        <Reveal>
                            <p><em>Sepuluh dunia, satu karakter.</em> Pilih bentuknya dulu, sisanya kita susun bersama sampai jadi milikmu.</p>
                        </Reveal>
                    </div>
                </section>
            </div>
        </SketchLayout>
    );
}
