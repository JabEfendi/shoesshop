/** resources/js/Pages/Sketch/Checkout.jsx
 * Halaman checkout (langkah 6 dari 6): form alamat, hitung ongkir dinamis, pilih metode pembayaran DP, dan submit pesanan.
 */
import { useEffect, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import { Reveal } from '../../Components/Parallax/index.jsx';
import { fetchJson, isServerMode } from '../../lib/api';

/** Halaman checkout: alamat, ekspedisi, dan pembayaran DP 50%.
 * 
 * @param {{expedisi: Array, payment_rules: Object, subtotal: number, alamat_default: Object}} props
 * @returns {JSX.Element}
 */
export default function Checkout({ expedisi, payment_rules, subtotal, alamat_default }) {
    const server = isServerMode();
    const [serverData, setServerData] = useState(null);
    const [ships, setShips] = useState(expedisi || []);
    const [rateInfo, setRateInfo] = useState(null);
    const [ratesLoading, setRatesLoading] = useState(false);
    const [ongkirIdx, setOngkirIdx] = useState(0);
    const [paymentMethod, setPaymentMethod] = useState('qris');
    const { data, setData, post, processing, errors } = useForm({
        recipient_name: alamat_default.penerima || '', phone: alamat_default.hp || '', address: alamat_default.alamat || '',
        city: alamat_default.kota || '', postal_code: alamat_default.kode_pos || '', notes: alamat_default.catatan || '',
        shipping_method: expedisi[0].id, shipping_price: expedisi[0].price, payment_method: 'qris', tos: false,
    });

    // Di Laravel: ambil ongkir, subtotal, dan alamat nyata dari sesi server.
    // Ambil data checkout (ongkir, subtotal, alamat) dari sesi server; redirect ke login bila 401.
    useEffect(() => {
        if (!server) return undefined;
        let alive = true;

        fetchJson('/checkout').then((result) => {
            if (!alive) return;
            if (result.status === 401) { window.location.assign('/login'); return; }
            if (result.ok && Array.isArray(result.body.expedisi)) setServerData(result.body);
            else if (result.ok && result.body.redirect) window.location.assign(result.body.redirect);
        });

        return () => { alive = false; };
    }, [server]);

    useEffect(() => {
    // Saat data server tiba, sinkronkan daftar ekspedisi, pilihan ongkir, dan isi form.
        if (!serverData) return;
        const first = serverData.expedisi[0];
        setShips(serverData.expedisi);
        setRateInfo(null);
        setOngkirIdx(0);
        setPaymentMethod('qris');
        setData({
            recipient_name: serverData.alamat_default?.penerima || '',
            phone: serverData.alamat_default?.hp || '',
            address: serverData.alamat_default?.alamat || '',
            city: serverData.alamat_default?.kota || '',
            postal_code: serverData.alamat_default?.kode_pos || '',
            notes: serverData.alamat_default?.catatan || '',
            shipping_method: first.id,
            shipping_price: first.price,
            payment_method: 'qris',
            tos: false,
        });
    }, [serverData]);

    // Ongkir dinamis: hitung ulang saat kode pos lengkap. Pilihan disimpan di form
    // Hitung ulang ongkir saat kode pos 5 digit valid (debounce 450ms); server tetap memvalidasi ulang saat submit.
    // dan tetap divalidasi ulang oleh server saat checkout.
    useEffect(() => {
        if (!server) return undefined;
        const postal = String(data.postal_code || '').trim();

        if (!/^\d{5}$/.test(postal)) {
            setRateInfo(null);
            return undefined;
        }

        let alive = true;
        setRatesLoading(true);

        const timer = setTimeout(() => {
            fetchJson('/checkout/shipping-rates', {
                method: 'POST',
                body: JSON.stringify({ postal_code: postal }),
            }).then((result) => {
                if (!alive) return;
                setRatesLoading(false);

                if (result.ok && Array.isArray(result.body.rates) && result.body.rates.length > 0) {
                    setShips(result.body.rates);
                    setRateInfo({
                        source: result.body.source,
                        notice: result.body.notice,
                        weight: result.body.weight_grams,
                    });

                    const selected = result.body.rates.find((rate) => rate.id === data.shipping_method) || result.body.rates[0];
                    setOngkirIdx(result.body.rates.indexOf(selected));
                    setData('shipping_method', selected.id);
                    setData('shipping_price', selected.price);
                    return;
                }

                setRateInfo({ notice: result.body?.message || 'Gagal memuat tarif pengiriman.' });
            }).catch(() => {
                if (!alive) return;
                setRatesLoading(false);
                setRateInfo({ notice: 'Tidak bisa memuat tarif pengiriman. Menggunakan tarif terakhir.' });
            });
        }, 450);

        return () => { alive = false; clearTimeout(timer); };
    }, [server, data.postal_code]);

    const rules = serverData?.payment_rules ?? payment_rules;
    const sub = serverData?.subtotal ?? subtotal;
    const current = ships[ongkirIdx] || ships[0] || { name: 'Ongkir', etd: '-', price: 0 };
    const ongkir = current.price;
    const total = sub + ongkir;
    const dp = Math.ceil(total * (rules.dp_pct / 100));
    const sisa = total - dp;

    return (
        <SketchLayout title="Checkout — SHOESHOP.ID" active="Collection"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Kustomisasi', href: '/sketch/custom', done: true },
                { label: 'Pilih Ukuran', href: '/sketch/sizing', done: true },
                { label: 'Keranjang', href: '/sketch/cart', done: true },
                { label: 'Checkout', active: true },
            ]}>
            <form aria-busy={processing} className="atelier-checkout" onSubmit={(event) => { event.preventDefault(); post('/checkout'); }}>
            // Submit form checkout ke server lewat Inertia; validasi ditampilkan dari `errors`.
            <section style={{ background: '#fbf8f0', padding: 'clamp(40px,6vw,72px) 0' }}>
                <div className="hm-container">
                    <Reveal>
                        <span className="hm-kicker"><i className="fas fa-flag-checkered mr-2" /> Final · Langkah 6 dari 6</span>
                        <h1 className="hm-display mt-2 mb-4" style={{ fontWeight: 800, fontSize: 'clamp(1.6rem,3.4vw,2.4rem)' }}>Checkout Order</h1>
                    </Reveal>

                    <div className="atelier-checkout-guide"><span>01 / Alamat</span><span>02 / Pengiriman</span><span>03 / Pembayaran</span></div>
                    {Object.keys(errors).length > 0 && <div role="alert" className="atelier-form-errors"><strong>Periksa kembali pesananmu.</strong><ul>{Object.entries(errors).map(([field, message]) => <li key={field}>{message}</li>)}</ul></div>}
                    <div className="row">
                        <div className="col-lg-8 mb-4">
                            <Reveal delay={1}>
                                <div className="hm-panel p-4 mb-3">
                                    <h6 className="hm-display mb-3" style={{ fontWeight: 800 }}><i className="fas fa-location-dot mr-2" style={{ color: '#5b4744' }} />Alamat Pengiriman</h6>
                                    <div className="row">
                                        <div className="col-md-6 mb-3">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>NAMA PENERIMA</label>
                                            <input aria-label="Nama penerima" autoComplete="shipping name" type="text" value={data.recipient_name} onChange={e => setData('recipient_name', e.target.value)} className="form-control" />
                                            {errors.recipient_name && <small className="text-danger">{errors.recipient_name}</small>}
                                        </div>
                                        <div className="col-12 mb-0">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>CATATAN PENGIRIMAN</label>
                                            <textarea aria-label="Catatan pengiriman" rows={2} value={data.notes} onChange={e => setData('notes', e.target.value)} className="form-control" />
                                            {errors.notes && <small className="text-danger">{errors.notes}</small>}
                                        </div>
                                        <div className="col-md-6 mb-3">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>NO. HP / WA</label>
                                            <input aria-label="Nomor HP atau WhatsApp" autoComplete="shipping tel" type="tel" value={data.phone} onChange={e => setData('phone', e.target.value)} className="form-control" />
                                            {errors.phone && <small className="text-danger">{errors.phone}</small>}
                                        </div>
                                        <div className="col-12 mb-3">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>ALAMAT LENGKAP</label>
                                            <textarea aria-label="Alamat lengkap" autoComplete="shipping street-address" rows={3} value={data.address} onChange={e => setData('address', e.target.value)} className="form-control" />
                                            {errors.address && <small className="text-danger">{errors.address}</small>}
                                        </div>
                                        <div className="col-md-6 mb-3">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>KOTA / KABUPATEN</label>
                                            <input aria-label="Kota atau kabupaten" autoComplete="shipping address-level2" type="text" value={data.city} onChange={e => setData('city', e.target.value)} className="form-control" />
                                            {errors.city && <small className="text-danger">{errors.city}</small>}
                                        </div>
                                        <div className="col-md-6 mb-3">
                                            <label className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>KODE POS</label>
                                            <input aria-label="Kode pos" autoComplete="shipping postal-code" inputMode="numeric" type="text" value={data.postal_code} onChange={e => setData('postal_code', e.target.value)} className="form-control" />
                                            {errors.postal_code && <small className="text-danger">{errors.postal_code}</small>}
                                        </div>
                                    </div>
                                </div>
                            </Reveal>

                            <Reveal delay={2}>
                                <div className="hm-panel p-4 mb-3">
                                    <h6 className="hm-display mb-3" style={{ fontWeight: 800 }}><i className="fas fa-truck mr-2" style={{ color: '#5b4744' }} />Pilih Ekspedisi</h6>
                                    {ratesLoading && <div className="mb-2" style={{ fontSize: 12, color: '#64634f' }}><i className="fas fa-spinner fa-spin mr-1" /> Menghitung ongkir untuk kode pos {data.postal_code}…</div>}
                                    {rateInfo?.notice && !ratesLoading && <div className="mb-2" style={{ fontSize: 12, color: '#8a6a1f' }}><i className="fas fa-circle-info mr-1" />{rateInfo.notice}</div>}
                                    {rateInfo?.source === 'biteship' && !rateInfo?.notice && <div className="mb-2 hm-mono" style={{ fontSize: 10.5, color: '#64634f' }}>Tarif Biteship · total berat {rateInfo.weight || 0} g</div>}
                                    {errors.shipping_method && <div className="mb-2" style={{ fontSize: 12, color: '#b7410e' }}>{errors.shipping_method}</div>}
                                    {ships.map((e, i) => (
                                        <button type="button" aria-pressed={ongkirIdx === i} key={e.id || e.name} onClick={() => { setOngkirIdx(i); setData('shipping_method', e.id); setData('shipping_price', e.price); }}
                                            className="atelier-shipping-option d-flex justify-content-between align-items-center p-3 mb-2"
                                            style={{
                                                cursor: 'pointer', borderRadius: 6,
                                                background: ongkirIdx === i ? 'rgba(91,71,68,.12)' : '#faf8f4',
                                                border: ongkirIdx === i ? '1px solid #5b4744' : '1px solid rgba(46,47,36,.06)',
                                            }}>
                                            <div className="text-left">
                                                <b>{ongkirIdx === i && <i className="fas fa-check-circle mr-2" style={{ color: '#5b4744' }} />}{e.name}</b>
                                                <div style={{ fontSize: 12.5, color: '#64634f' }}>Estimasi {e.etd}</div>
                                            </div>
                                            <span style={{ color: '#5b4744', fontWeight: 900, fontSize: 16 }}>{fmt(e.price)}</span>
                                        </button>
                                    ))}
                                </div>
                            </Reveal>

                            <Reveal delay={3}>
                                <div className="hm-panel p-4">
                                    <h6 className="hm-display mb-3" style={{ fontWeight: 800 }}>
                                        <i className="fas fa-money-bill-transfer mr-2" style={{ color: '#5b4744' }} />Pembayaran — <span style={{ color: '#5b4744' }}>DP {rules.dp_pct}%</span> di Depan
                                    </h6>
                                    <div className="p-3 mb-3" style={{ background: '#eef5fb', borderRadius: 8, fontSize: 13 }}>
                                        <i className="fas fa-circle-info mr-1" style={{ color: '#3a7ca5' }} />
                                        DP dibayar sekarang untuk mulai produksi. Pelunasan dibayar setelah sepatu selesai — kamu diinfokan via WhatsApp, tombol pelunasan muncul di Dashboard Order.
                                    </div>
                                    <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>METODE DP</div>
                                    <div className="d-flex flex-wrap gap-2 mb-3">
                                        {Object.entries(rules.methods).map(([id, m]) => {
                                            const active = paymentMethod === id;
                                            return (
                                                <button type="button" aria-pressed={active} key={id} onClick={() => { setPaymentMethod(id); setData('payment_method', id); }} className="hm-btn" style={{
                                                    padding: '11px 18px', fontSize: 12.5,
                                                    background: active ? 'linear-gradient(135deg,#5b4744,#5b4744)' : '#fff',
                                                    color: active ? '#17140c' : '#2e2f24',
                                                    border: active ? '1px solid transparent' : '1px solid rgba(46,47,36,.18)',
                                                }}>
                                                    <i className={`fas ${id === 'qris' ? 'fa-qrcode' : 'fa-building-columns'}`} /> {m}
                                                    {active && id === 'qris' && <span className="hm-tag ml-2" style={{ background: 'rgba(46,47,36,.15)', color: '#2e2f24', border: 0 }}>Rekomendasi</span>}
                                                </button>
                                            );
                                        })}
                                    </div>
                                    <div className="p-3" style={{ background: 'rgba(91,71,68,.1)', borderRadius: 8, fontSize: 13 }}>
                                        <i className="fas fa-shield-halved mr-1" style={{ color: '#5b4744' }} />
                                        <b>Order terlindungi.</b> Produksi mulai setelah DP diterima. Gagal produksi = 100% refund DP.
                                    </div>
                                </div>
                            </Reveal>

                            <Reveal delay={3}>
                                <div className="p-3 mt-3" style={{ background: '#fdece6', borderRadius: 8, fontSize: 12.5 }}>
                                    <i className="fas fa-triangle-exclamation mr-1" style={{ color: '#b7410e' }} />
                                    <b>Garansi & Retur:</b> 3 hari sejak barang diterima. Wajib video unboxing penuh. Ongkir retur ditanggung buyer.
                                </div>
                            </Reveal>
                        </div>

                        <div className="col-lg-4">
                            <Reveal delay={1}>
                                <div className="hm-panel p-4" style={{ position: 'sticky', top: 90 }}>
                                    <h6 className="hm-display mb-3" style={{ fontWeight: 800 }}>Ringkasan Order</h6>
                                    <div className="d-flex justify-content-between mb-1" style={{ fontSize: 14 }}>
                                        <span>Subtotal</span><b>{fmt(sub)}</b>
                                    </div>
                                    <div className="d-flex justify-content-between mb-1" style={{ fontSize: 14 }}>
                                        <span><i className="fas fa-truck mr-1" /> {current.name}</span><b>{fmt(ongkir)}</b>
                                    </div>
                                    <div className="d-flex justify-content-between align-items-end border-top mt-2 pt-2 mb-1" style={{ borderColor: 'rgba(46,47,36,.1)' }}>
                                        <b>TOTAL TAGIHAN</b>
                                        <span className="hm-display" style={{ color: '#5b4744', fontWeight: 800, fontSize: 21 }}>{fmt(total)}</span>
                                    </div>
                                    <div style={{ fontSize: 12, color: '#64634f' }} className="mb-3">Produksi ± 7 hari dari DP terverifikasi.</div>

                                    <div className="p-3 mb-3" style={{ background: 'rgba(91,71,68,.12)', borderRadius: 8 }}>
                                        <div className="hm-mono mb-1" style={{ fontSize: 10.5, letterSpacing: '.1em', color: '#64634f' }}>
                                            <i className="fas fa-credit-card mr-1" /> DIBAYAR SEKARANG (DP {rules.dp_pct}%)
                                        </div>
                                        <div key={dp} aria-live="polite" className="hm-display atelier-price-update" style={{ color: '#5b4744', fontWeight: 800, fontSize: 30 }}>{fmt(dp)}</div>
                                        <div style={{ fontSize: 12, color: '#64634f' }}>Pelunasan nanti: <b>{fmt(sisa)}</b></div>
                                    </div>

                                    <div className="form-check mb-4" style={{ fontSize: 12.5 }}>
                                        <input id="tos" type="checkbox" checked={Boolean(data.tos)} onChange={(event) => setData('tos', event.target.checked)} className="form-check-input" aria-invalid={Boolean(errors.tos)} />
                                        <label htmlFor="tos" className="form-check-label">
                                            Saya setuju <Link href="/sketch/terms" target="_blank" rel="noopener noreferrer" style={{ color: '#5b4744', fontWeight: 700, textDecoration: 'underline' }}>Syarat & Ketentuan</Link> (DP tidak refund setelah produksi jalan, <Link href="/sketch/warranty" target="_blank" rel="noopener noreferrer" style={{ color: '#5b4744', fontWeight: 700, textDecoration: 'underline' }}>garansi 3 hari</Link> wajib video unboxing).
                                        </label>
                                        {errors.tos && <small className="text-danger d-block">{errors.tos}</small>}
                                    </div>

                                    <div className="d-flex gap-2">
                                        <Link href="/sketch/cart" className="hm-btn hm-btn-outline-dark" style={{ padding: '11px 16px' }}><i className="fas fa-arrow-left" /></Link>
                                        <button type="submit" disabled={processing || !data.tos} className="hm-btn hm-btn-gold flex-grow-1"><i className="fas fa-bolt" /> {processing ? 'Memproses...' : 'Buat Pesanan & Bayar DP'}</button>
                                    </div>
                                    <div className="text-center mt-2 hm-mono" style={{ fontSize: 10.5, color: '#64634f' }}>
                                        Diarahkan ke halaman pembayaran QRIS/VA.
                                    </div>
                                </div>
                            </Reveal>
                        </div>
                    </div>
                </div>
            </section>
            </form>
        </SketchLayout>
    );
}
