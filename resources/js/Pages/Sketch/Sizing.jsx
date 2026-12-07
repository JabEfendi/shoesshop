/** resources/js/Pages/Sketch/Sizing.jsx
 * Halaman panduan ukuran (langkah 4 dari 6): input ukuran kaki, upload foto outline, size chart, lalu masukkan varian custom ke keranjang.
 */
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal } from '../../Components/Parallax/index.jsx';
import { fetchJson, isServerMode } from '../../lib/api';

/** Halaman pilih ukuran (langkah 4 dari 6).
 * 
 * @param {{chart: Array, next_url?: string}} props
 * @returns {JSX.Element}
 */
export default function Sizing({ chart, next_url }) {
    const { url, props } = usePage();
    const [serverUser, setServerUser] = useState(props?.auth?.user || null);
    const authed = Boolean(serverUser);

    // SPA statis tidak menerima props auth dari Inertia; ambil status login
    // langsung dari endpoint /auth/user supaya upload foto kaki tidak terkunci.
    useEffect(() => {
    // Mode SPA statis tidak menerima props auth; ambil status login dari /auth/user agar upload foto tidak terkunci.
        if (props?.auth?.user || !isServerMode()) return undefined;
        let alive = true;
        fetchJson('/auth/user').then((result) => {
            if (alive && result.ok) setServerUser(result.body.user || null);
        });
        return () => { alive = false; };
    }, [props?.auth?.user]);

    const params = useMemo(() => new URLSearchParams(url.split('?')[1] || ''), [url]);
    // Ambil model & pilihan dari query untuk rekonstruksi varian custom.
    const [size, setSize] = useState(42);
    const modelSlug = params.get('model') || 'boots';
    const selection = useMemo(() => {
        try { return JSON.parse(params.get('selection') || '{}'); } catch { return {}; }
    }, [params]);
    const [processing, setProcessing] = useState(false);
    const [fit, setFit] = useState({ left_length: '', right_length: '', left_width: '', right_width: '', notes: '' });
    const [footPhoto, setFootPhoto] = useState(null);
    const reviewUrl = `/sketch/custom/${modelSlug}/preview?selection=${encodeURIComponent(JSON.stringify(selection))}`;
    const addToCart = () => {
    // addToCart(): kirim varian custom + ukuran + data fit (dan foto kaki bila login) ke /cart.
        if (processing) return;
        setProcessing(true);
        const payload = { type: 'custom', model_slug: modelSlug, size, selection, fit };
        if (authed && footPhoto) payload.foot_photo = footPhoto;
        router.post('/cart', payload, { forceFormData: true, onFinish: () => setProcessing(false) });
    };
    return (
        <SketchLayout title="Sizing — SHOESHOP.ID" active="Size Guide"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Pilih Model', href: '/sketch/custom', done: true },
                { label: 'Custom Detail', href: '/sketch/custom/boots', done: true },
                { label: 'Review', href: '/sketch/custom/boots/preview', done: true },
                { label: 'Pilih Ukuran', active: true },
                { label: 'Checkout' },
            ]}>
            <section style={{ background: '#fbf8f0', padding: 'clamp(40px,6vw,72px) 0' }}>
                <div className="hm-container">
                    <Reveal>
                        <span className="hm-kicker"><i className="fas fa-ruler-combined mr-2" /> Customizer · Langkah 4 dari 6</span>
                        <h1 className="hm-display mt-2 mb-2" style={{ fontWeight: 800, fontSize: 'clamp(1.6rem,3.4vw,2.4rem)' }}>
                            Tentukan <span className="accent">Ukuranmu</span>
                        </h1>
                        <p style={{ color: '#64634f', maxWidth: 620 }}>
                            Ukur panjang kaki dari tumit sampai ujung jari terpanjang, lalu pilih ukuran EU dari panduan di bawah.
                        </p>
                    </Reveal>

                    <div className="row mt-4">
                        <div className="col-lg-6 mb-4">
                            <Reveal delay={1}>
                                <div className="hm-panel p-4 h-100">
                                    <span className="hm-kicker">Fit guide / Ukur di rumah</span>
                                    <h2 className="hm-serif mt-3">Pas dimulai dari ukuran.</h2>
                                    <ol className="atelier-measure-steps">{['Berdiri di atas kertas, dengan tumit menempel pada dinding.', 'Tandai ujung jari terpanjang. Ukur jarak dari tumit dalam sentimeter.', 'Ukur kedua kaki. Gunakan ukuran kaki yang lebih panjang.'].map((step, i) => <Reveal as="li" key={step} delay={i + 1}><span>0{i + 1}</span><p>{step}</p></Reveal>)}</ol>
                                     <p className="hm-mono" style={{ fontSize: 11 }}>Kamu dapat memasukkan ukuran manual dan upload foto outline kaki sebagai referensi pengrajin.</p>
                                     <div className="row mt-3">
                                         {['left_length', 'right_length', 'left_width', 'right_width'].map((field) => <div className="col-6 mb-2" key={field}><label className="hm-mono" style={{ fontSize: 9, color: '#64634f' }}>{field.replace('_', ' ').toUpperCase()} (CM)</label><input type="number" step="0.1" min="0" className="form-control" value={fit[field]} onChange={(e) => setFit((current) => ({ ...current, [field]: e.target.value }))} /></div>)}
                                     </div>
                                     <label className="hm-mono mt-2" style={{ fontSize: 10, color: '#64634f' }}>FOTO OUTLINE KAKI (OPSIONAL)</label>
                                     <input type="file" accept="image/*" className="form-control" disabled={!authed} onChange={(e) => setFootPhoto(e.target.files?.[0] || null)} />
                                     {!authed && (
                                         <p className="hm-mono mt-2" style={{ fontSize: 10.5, color: '#8a6d3b' }}>
                                             <i className="fas fa-lock mr-1" />
                                             <Link href="/login" className="text-decoration-underline">Masuk</Link> dulu untuk mengunggah foto kaki.
                                         </p>
                                     )}
                                     <textarea className="form-control mt-2" rows="2" placeholder="Catatan fit atau kenyamanan" value={fit.notes} onChange={(e) => setFit((current) => ({ ...current, notes: e.target.value }))} />
                                    <div className="mt-3 p-3" style={{ background: '#eef5fb', borderRadius: 8, fontSize: 13 }}>
                                        <i className="fas fa-circle-info mr-1" style={{ color: '#3a7ca5' }} />
                                        <b>Contoh:</b> panjang telapak 26.4 cm → rekomendasi <b>Size 42</b> (insole 26.8 cm).
                                    </div>
                                </div>
                            </Reveal>
                        </div>

                        <div className="col-lg-6 mb-4">
                            <Reveal delay={2}>
                                <div className="hm-panel p-4 h-100">
                                    <div className="font-weight-bold mb-3"><i className="fas fa-table mr-2" style={{ color: '#5b4744' }} />Opsi 2: Pakai Size Chart</div>
                                    <div className="table-responsive">
                                        <table className="table table-sm mb-0">
                                            <thead>
                                                <tr style={{ borderBottom: '2px solid rgba(46,47,36,.15)' }}>
                                                    <th className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>EU</th>
                                                    <th className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>INSOLE</th>
                                                    <th className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>PANJANG KAKI</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {chart.map((r, i) => (
                                                    <tr key={r.size} style={{ background: size === r.size ? 'rgba(91,71,68,.12)' : 'transparent' }}>
                                                        <td className="font-weight-bold">{r.size}</td>
                                                        <td>{r.insole_cm} cm</td>
                                                        <td style={{ fontSize: 12.5, color: '#64634f' }}>{r.recommended_for}</td>
                                                        <td>
                                                            <button type="button" aria-label={`Pilih ukuran EU ${r.size}`} aria-pressed={size === r.size} onClick={() => setSize(r.size)} className="btn btn-sm px-3" style={{
                                                                borderRadius: 4,
                                                                background: size === r.size ? '#2e2f24' : '#fff',
                                                                color: size === r.size ? 'var(--hm-brass-2)' : '#2e2f24',
                                                                border: size === r.size ? '1px solid #5b4744' : '1px solid rgba(46,47,36,.18)',
                                                            }}>
                                                                {size === r.size ? <><i className="fas fa-check mr-1" />Pilih</> : 'Pilih'}
                                                            </button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="mt-3 p-3" style={{ background: 'rgba(91,71,68,.1)', borderRadius: 8, fontSize: 12.5 }}>
                                        <i className="fas fa-lightbulb mr-1" style={{ color: '#5b4744' }} />
                                        <b>Tips:</b> kaki lebar atau suka kaos kaki tebal? pilih 1 size di atas rekomendasi.
                                    </div>
                                </div>
                            </Reveal>
                        </div>
                    </div>

                    <Reveal delay={1}>
                        <div className="hm-panel p-4 d-flex flex-wrap align-items-center justify-content-between">
                            <h5 key={size} aria-live="polite" className="mb-0 font-weight-bold atelier-price-update">
                                <i className="fas fa-circle-check mr-2" style={{ color: '#4c6338' }} />
                                 Terpilih: <span className="hm-tag ml-2">Size {size} EU · Insole {chart.find(r => r.size === size)?.insole_cm} cm</span>
                            </h5>
                            <div className="d-flex gap-2 mt-3 mt-md-0">
                                <Link href={reviewUrl} className="hm-btn hm-btn-outline-dark" style={{ padding: '11px 18px' }}>
                                    <i className="fas fa-arrow-left" /> Kembali
                                </Link>
                                <button type="button" disabled={processing} aria-busy={processing} onClick={addToCart} className="hm-btn hm-btn-gold">
                                    Masuk Keranjang <i className="fas fa-cart-shopping" />
                                </button>
                            </div>
                        </div>
                    </Reveal>
                </div>
            </section>
        </SketchLayout>
    );
}
