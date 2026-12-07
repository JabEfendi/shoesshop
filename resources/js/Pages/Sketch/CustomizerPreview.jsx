/** resources/js/Pages/Sketch/CustomizerPreview.jsx
 * Halaman review konfigurasi custom (langkah 3 dari 6): ringkasan pilihan, preview 3D final, dan total harga sebelum pilih ukuran.
 */
import { lazy, Suspense, useMemo } from 'react';
import { useSyncShoeStore } from '../../Components/Sketch/useSyncShoeStore';
import { Link, usePage } from '@inertiajs/react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import { Reveal, SectionHeading } from '../../Components/Parallax/index.jsx';
const Shoe3DStage = lazy(() => import('../../Components/Sketch/Shoe3DStage'));
// Stage 3D final di-lazy-load agar hanya dimuat saat halaman review dibuka.

/** Halaman review konfigurasi custom (langkah 3 dari 6).
 * 
 * @param {{model: Object, elements: Array, lead_time: string, garansi: string}} props
 * @returns {JSX.Element}
 */
export default function CustomizerPreview({ model, elements, lead_time, garansi }) {
    const modelElements = model.customElements || model.custom_elements;
    elements = modelElements ? elements.filter((element) => modelElements.includes(element.slug)) : elements;
    const { url } = usePage();
    const selected = useMemo(() => {
    // Baca `selection` dari query URL dan normalisasi agar indeks valid terhadap default elemen.
        let raw;
        try { raw = JSON.parse(new URLSearchParams(url.split('?')[1] || '').get('selection') || '{}'); } catch { raw = {}; }
        return Object.fromEntries(elements.map(e => [e.slug, Number.isInteger(raw?.[e.slug]) && e.defaults[raw[e.slug]] ? raw[e.slug] : 0]));
    }, [url, elements]);
    useSyncShoeStore(elements, selected, model);
    // Sinkronkan pilihan ke store sepatu untuk render stage 3D.
    const editUrl = `/sketch/custom/${model.slug}?selection=${encodeURIComponent(JSON.stringify(selected))}`;
    const picks = elements.map((e, i) => ({
    // Rangkum tiap pilihan (nilai opsi + harga tambahan) dan total akhir.
        el: e,
        v: e.defaults[selected[e.slug] ?? 0],
        add: e.defaults[selected[e.slug] ?? 0]?.p || 0,
    }));
    const addOns = picks.reduce((t, p) => t + p.add, 0);
    const total = model.price + addOns;

    return (
        <SketchLayout title={`Review Custom ${model.name}`} active="3D Custom"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Pilih Model', href: '/sketch/custom', done: true },
                { label: 'Custom Detail', href: `/sketch/custom/${model.slug}`, done: true },
                { label: 'Review Konfigurasi', active: true },
                { label: 'Ukuran' },
                { label: 'Checkout' },
            ]}>
            <section style={{ background: '#fbf8f0' }}>
                <div className="hm-container py-4 py-md-5">
                    <Reveal>
                        <span className="hm-kicker"><i className="fas fa-clipboard-check mr-2" /> Customizer · Langkah 3 dari 6</span>
                        <h1 className="hm-display mt-2 mb-4" style={{ fontWeight: 800, fontSize: 'clamp(1.7rem,3.6vw,2.6rem)' }}>
                            Review Konfigurasi <span className="accent">{model.name}</span>
                        </h1>
                    </Reveal>

                    <div className="row">
                        <div className="col-lg-7 mb-4">
                            <Reveal>
                                <div className="hm-panel p-2" style={{ background: '#0e1015', border: '1px solid rgba(91,71,68,.25)' }}>
                                    <Suspense fallback={<div style={{ height: 520 }} className="d-flex align-items-center justify-content-center text-white">Memuat preview 3D...</div>}><Shoe3DStage glb={model.glb} slug={model.previewSlug || model.slug} model={model.previewSlug || model.slug} height={520} badge="360° Preview Final" /></Suspense>
                                </div>
                                <div className="d-flex flex-wrap gap-2 mt-3">
                                    <span className="hm-tag"><i className="fas fa-clock" /> {lead_time}</span>
                                    <span className="hm-tag"><i className="fas fa-shield-halved" /> Garansi {garansi}</span>
                                </div>
                            </Reveal>
                        </div>

                        <div className="col-lg-5 mb-4">
                            <Reveal delay={1}>
                                <div className="hm-panel p-4 mb-3">
                                    <div className="hm-mono mb-3" style={{ fontSize: 10.5, letterSpacing: '.16em', textTransform: 'uppercase', color: '#64634f' }}>
                                        <i className="fas fa-list-check mr-2" /> Detail konfigurasi
                                    </div>
                                    <div className="d-flex justify-content-between py-2" style={{ borderBottom: '1px solid rgba(46,47,36,.08)', fontSize: 13.5 }}>
                                        <span className="font-weight-bold">Model</span><span>{model.name}</span>
                                    </div>
                                    {picks.map(p => (
                                        <div key={p.el.slug} className="atelier-spec-row d-flex justify-content-between align-items-center py-2" style={{ borderBottom: '1px solid rgba(46,47,36,.06)', fontSize: 13.5 }}>
                                            <span style={{ color: '#64634f' }}>{p.el.label}</span>
                                            <span className="text-right">
                                                <span className="font-weight-bold d-block">{p.v.n}</span>
                                                <span className="hm-mono" style={{ fontSize: 10.5, color: p.add ? '#5b4744' : '#4c6338' }}>
                                                    {p.add ? `+${fmt(p.add)}` : 'STANDARD'}
                                                </span>
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </Reveal>

                            <Reveal delay={2}>
                                <div className="hm-panel p-4" style={{ background: '#2e2f24', color: '#fff', border: '1px solid rgba(91,71,68,.3)' }}>
                                    <div className="d-flex justify-content-between mb-1" style={{ fontSize: 13, color: 'rgba(255,255,255,.62)' }}>
                                        <span>Base Price</span><span>{fmt(model.price)}</span>
                                    </div>
                                    {picks.filter(p => p.add > 0).map(p => (
                                        <div key={p.el.slug} className="d-flex justify-content-between mb-1" style={{ fontSize: 13, color: 'var(--hm-brass-2)' }}>
                                            <span>+ {p.v.n}</span><span>+ {fmt(p.add)}</span>
                                        </div>
                                    ))}
                                    <div className="d-flex justify-content-between mb-1" style={{ fontSize: 12.5, color: 'rgba(255,255,255,.5)' }}>
                                        <span>Add-ons Total</span><span>{fmt(addOns)}</span>
                                    </div>
                                    <div className="d-flex justify-content-between align-items-end border-top mt-3 pt-3" style={{ borderColor: 'rgba(255,255,255,.1)' }}>
                                        <span className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', color: 'rgba(255,255,255,.6)' }}>TOTAL</span>
                                        <span className="hm-display" style={{ fontWeight: 800, fontSize: 28, color: 'var(--hm-brass-2)', lineHeight: 1 }}>{fmt(total)}</span>
                                    </div>
                                    <div className="d-flex gap-2 mt-4">
                                        <Link href={editUrl} className="hm-btn hm-btn-ghost" style={{ padding: '11px 16px' }}>
                                            <i className="fas fa-pen" /> Ubah
                                        </Link>
                                        <Link href={`/sketch/sizing?model=${model.slug}&selection=${encodeURIComponent(JSON.stringify(selected))}`} className="hm-btn hm-btn-gold flex-grow-1">
                                            Pilih Ukuran <i className="fas fa-ruler" />
                                        </Link>
                                    </div>
                                </div>
                            </Reveal>
                        </div>
                    </div>
                </div>
            </section>
        </SketchLayout>
    );
}
