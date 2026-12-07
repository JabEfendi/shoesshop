/** resources/js/Pages/Sketch/OrderDashboard.jsx
 * Dashboard pesanan pelanggan: timeline produksi, status pengiriman, tagihan & pelunasan, serta aksi bayar/batal/simulasi demo.
 */
import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import { Hero, Reveal } from '../../Components/Parallax/index.jsx';
import { isServerMode, submitJson } from '../../lib/api';
import { paymentStatusLabel } from '../../lib/labels';

/** Badge status satu langkah timeline (selesai / aktif / menunggu).
 * 
 * @param {{s: 'done'|'active'|string}} props
 * @returns {JSX.Element}
 */
function StatusBadge({ s }) {
    if (s === 'done') return <span className="hm-tag" style={{ background: 'rgba(74,124,89,.14)', borderColor: 'rgba(74,124,89,.4)', color: '#3d6b4b' }}><i className="fas fa-check" /> Selesai</span>;
    if (s === 'active') return <span className="hm-tag" style={{ background: 'rgba(91,71,68,.18)', borderColor: 'rgba(91,71,68,.5)', color: '#8a6a1f' }}><i className="fas fa-circle-dot" /> Tahap saat ini</span>;
    return <span className="hm-tag" style={{ color: '#64634f' }}>Menunggu</span>;
}

const fmtDate = (iso) => {
// Memformat tanggal ISO ke string lokal Indonesia; balas string kosong bila tidak valid.
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

/** Timeline pengiriman dari event provider / input manual. */
/** Panel pengiriman: ekspedisi, resi, tautan lacak, dan riwayat perjalanan.
 * 
 * @param {{shipment: Object|null}} props
 * @returns {JSX.Element}
 */
function ShipmentPanel({ shipment }) {
    if (!shipment) {
        return (
            <div className="mt-4 p-3" style={{ background: 'rgba(46,47,36,.05)', borderRadius: 8, fontSize: 13, color: '#64634f' }}>
                <i className="fas fa-box mr-1" /> Data pengiriman (kurir & nomor resi) akan muncul di sini setelah paket diserahkan ke ekspedisi.
            </div>
        );
    }

    return (
        <div className="mt-4 hm-panel p-0" style={{ boxShadow: 'none' }}>
            <div className="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style={{ background: 'rgba(91,71,68,.1)', borderTopLeftRadius: 7, borderTopRightRadius: 7 }}>
                <b style={{ fontSize: 13.5 }}><i className="fas fa-truck-fast mr-2" style={{ color: '#5b4744' }} />Pengiriman</b>
                <span className="hm-tag" style={{ background: 'rgba(91,71,68,.14)', borderColor: 'rgba(91,71,68,.35)', color: '#5b4744' }}>
                    {shipment.status_label}
                </span>
            </div>
            <div className="p-3" style={{ fontSize: 13 }}>
                <div className="d-flex justify-content-between py-1">
                    <span style={{ color: '#64634f' }}>Ekspedisi</span>
                    <b>{shipment.courier_label}{shipment.service ? ` · ${shipment.service}` : ''}</b>
                </div>
                <div className="d-flex justify-content-between py-1">
                    <span style={{ color: '#64634f' }}>Nomor resi</span>
                    <b className="hm-mono" style={{ fontSize: 12.5 }}>{shipment.tracking_number || '—'}</b>
                </div>
                {shipment.shipped_at && (
                    <div className="d-flex justify-content-between py-1">
                        <span style={{ color: '#64634f' }}>Diserahkan ke kurir</span>
                        <span>{fmtDate(shipment.shipped_at)}</span>
                    </div>
                )}
                {shipment.tracking_url && shipment.tracking_number && (
                    <a href={shipment.tracking_url} target="_blank" rel="noopener noreferrer" className="hm-btn hm-btn-outline-dark mt-2 w-100" style={{ padding: '9px 14px', fontSize: 12 }}>
                        <i className="fas fa-arrow-up-right-from-square" /> Lacak di situs {shipment.courier_label}
                    </a>
                )}

                {shipment.events?.length > 0 && (
                    <div className="mt-3">
                        <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.12em', textTransform: 'uppercase', color: '#64634f' }}>Riwayat Pelacakan</div>
                        <ol className="list-unstyled mb-0" style={{ borderLeft: '2px solid rgba(46,47,36,.12)', paddingLeft: 14 }}>
                            {shipment.events.map((ev, i) => (
                                <li key={`${ev.occurred_at}-${i}`} className="mb-2" style={{ position: 'relative' }}>
                                    <span aria-hidden="true" style={{
                                        position: 'absolute', left: -21, top: 5, width: 8, height: 8, borderRadius: '50%',
                                        background: i === 0 ? '#5b4744' : 'rgba(46,47,36,.25)',
                                    }} />
                                    <div style={{ fontWeight: 600 }}>{ev.description}</div>
                                    <div className="hm-mono" style={{ fontSize: 10.5, color: '#64634f' }}>
                                        {fmtDate(ev.occurred_at)}{ev.location ? ` · ${ev.location}` : ''}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </div>
                )}

                {(!shipment.events || shipment.events.length === 0) && (
                    <div className="mt-2" style={{ fontSize: 12, color: '#64634f' }}>
                        <i className="fas fa-circle-info mr-1" /> Belum ada riwayat perjalanan. Gunakan tombol lacak di atas untuk melihat posisi terbaru di situs ekspedisi.
                    </div>
                )}
            </div>
        </div>
    );
}

/** Dashboard pesanan pelanggan.
 * 
 * @param {{orders?: Array, tracking_meta?: Object}} props
 * @returns {JSX.Element}
 */
export default function OrderDashboard({ orders = [], tracking_meta }) {
    const [filter, setFilter] = useState('all');
    const [serverData, setServerData] = useState(null);
    const [needsLogin, setNeedsLogin] = useState(false);
    const [paying, setPaying] = useState('');
    const [payError, setPayError] = useState('');
    const [demoAdvancing, setDemoAdvancing] = useState('');
    const [cancelling, setCancelling] = useState('');

    const startPayment = async (order, type) => {
    // startPayment(): mulai pembayaran DP/pelunasan dan arahkan ke halaman pembayaran.
        setPayError('');

        if (!isServerMode() || !order.order_id) {
            setPayError('Pembayaran online hanya tersedia saat situs dilayani server Laravel.');
            return;
        }

        setPaying(`${order.order_id}-${type}`);
        const result = await submitJson(`/orders/${order.order_id}/payments/${type === 'dp' ? 'dp' : 'settlement'}`, {});
        setPaying('');

        if (result.ok && result.body?.payment_url) {
            window.location.assign(result.body.payment_url);
            return;
        }

        setPayError(result.body?.message || (result.offline ? 'Server tidak dapat dihubungi.' : 'Gagal memulai pembayaran.'));
    };

    const cancelOrder = async (order) => {
    // cancelOrder(): konfirmasi lalu batalkan pesanan yang belum masuk produksi.
        setPayError('');

        if (!isServerMode() || !order.order_id) {
            setPayError('Pembatalan hanya tersedia saat situs dilayani server Laravel.');
            return;
        }

        if (!window.confirm('Batalkan pesanan ini? Pesanan yang sudah masuk produksi tidak dapat dibatalkan.')) {
            return;
        }

        setCancelling(order.order_id);
        const result = await submitJson(`/orders/${order.order_id}/cancel`, {});
        setCancelling('');

        if (result.ok) {
            window.location.reload();
            return;
        }

        setPayError(result.body?.message || (result.offline ? 'Server tidak dapat dihubungi.' : 'Gagal membatalkan pesanan.'));
    };

    const advanceDemo = async (order) => {
    // advanceDemo(): jalankan langkah simulasi demo (khusus presentasi, bukan transaksi nyata).
        if (!order.demo?.advance_url) return;

        setPayError('');
        setDemoAdvancing(order.order_id);
        const result = await submitJson(order.demo.advance_url, {});
        setDemoAdvancing('');

        if (result.ok) {
            window.location.reload();
            return;
        }

        setPayError(result.body?.message || (result.offline ? 'Server tidak dapat dihubungi.' : 'Gagal menjalankan simulasi demo.'));
    };

    // Jalur SPA statis: ambil data nyata dari DB bila user sudah login.
    // Kalau belum login (401) / server mati, tetap pakai data lokal.
    useEffect(() => {
    // Ambil pesanan nyata dari server bila login; jika 401/server mati, tetap pakai data lokal.
        let alive = true;

        fetch('/sketch/account/orders', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((response) => {
                if (response.status === 401) {
                    if (alive) setNeedsLogin(true);
                    return null;
                }
                return response.ok ? response.json() : null;
            })
            .then((data) => {
                if (alive && Array.isArray(data?.orders)) setServerData(data);
            })
            .catch(() => {});

        return () => { alive = false; };
    }, []);

    const liveOrders = serverData?.orders ?? orders;
    // Pilih sumber data live (server) atau fallback props/lokal, lalu hitung filter & statistik.
    const liveMeta = serverData?.tracking_meta ?? tracking_meta;

    const visibleOrders = liveOrders.filter(o => filter === 'all' || (filter === 'pending' ? o.payment_status === 'pending' : o.status === 'completed'));
    // Filter pesanan: semua / menunggu DP / selesai.
    const activeOrders = liveOrders.filter(o => o.status !== 'completed');
    const stats = [
        ['Total Order', liveOrders.length, '#2e2f24'],
        ['Menunggu DP', liveOrders.filter(o => o.payment_status === 'pending').length, '#5b4744'],
        ['Sisa Pelunasan', fmt(liveOrders.reduce((sum, o) => sum + (o.tagihan?.pelunasan_sisa || 0), 0)), '#b7410e'],
        ['Order Aktif', activeOrders.length, '#4c6338'],
    ];

    return (
        <SketchLayout title="Order Dashboard — SHOESHOP.ID" active=""
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Account', active: true },
                { label: 'Pesanan & Status Produksi' },
                { label: 'Pelunasan' },
                { label: 'Garansi' },
            ]}>
            <Hero
                image="/assets/images/products/chelsea-boots/back-side.jpeg"
                imageSpeed={0.16}
                height="46vh"
                minHeight={340}
                eyebrow="Account · Order Dashboard"
                kickerIcon="fas fa-clipboard-list"
                title={<>Pesanan <span className="accent">& Produksi</span></>}
                subtitle="Pantau status produksi, posisi paket, bayar pelunasan, dan klaim garansi dari satu tempat."
            />

            <section style={{ background: '#fbf8f0', padding: 'clamp(40px,6vw,72px) 0' }}>
                <div className="hm-container">
                    {needsLogin && (
                        <div className="hm-panel p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center" style={{ gap: 10 }}>
                            <span style={{ fontSize: 13 }}><i className="fas fa-user-lock mr-2" style={{ color: '#8a6a1f' }} />Masuk untuk melihat pesanan dan status pengiriman akunmu.</span>
                            <Link href="/login" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 12 }}>Masuk</Link>
                        </div>
                    )}
                    <div className="row mb-4">
                        {stats.map(([label, val, color], i) => (
                            <div key={label} className="col-6 col-md-3 mb-3">
                                <Reveal delay={(i % 4) + 1}>
                                    <div className="hm-panel p-3 h-100">
                                        <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', color: '#64634f', textTransform: 'uppercase' }}>{label}</div>
                                        <div className="hm-display mt-1" style={{ fontSize: 26, fontWeight: 800, color }}>{val}</div>
                                    </div>
                                </Reveal>
                            </div>
                        ))}
                    </div>

                    {liveOrders.length === 0 && <div className="hm-panel p-5 text-center"><h3 className="hm-display">Belum ada pesanan</h3><p>Pesanan yang dibuat setelah checkout akan muncul di sini.</p></div>}
                    <div className="atelier-toolbar"><div className="atelier-filters" aria-label="Filter pesanan">{[['all', 'Semua'], ['pending', 'Menunggu DP'], ['completed', 'Selesai']].map(([value, label]) => <button key={value} type="button" aria-pressed={filter === value} onClick={() => setFilter(value)}>{label}</button>)}</div><span className="hm-mono" aria-live="polite">{visibleOrders.length} pesanan</span></div>
                    {liveOrders.length > 0 && visibleOrders.length === 0 && <p className="hm-panel p-4">Tidak ada pesanan pada kategori ini.</p>}
                    {liveOrders.length === 0 && <Link href="/sketch/shop" className="hm-btn hm-btn-gold mb-4">Jelajahi koleksi</Link>}
                    {visibleOrders.map((o, idx) => {
                        const tracking = o.tracking || {};
                        const steps = tracking.steps || [];
                        const shipment = tracking.shipment;
                        const stageLabel = tracking.stage_label || o.stage_label || o.status;
                        const orderItems = o.items || [];
                        const firstItem = orderItems[0] || {};

                        return (
                            <Reveal key={o.id} delay={1}>
                                <div className="hm-panel mb-4" style={{ borderColor: idx === 0 ? 'rgba(91,71,68,.5)' : undefined }}>
                                    <div className="d-flex flex-wrap justify-content-between align-items-center p-3"
                                        style={{ background: idx === 0 ? '#2e2f24' : '#faf8f4', color: idx === 0 ? '#fff' : '#2e2f24', borderTopLeftRadius: 7, borderTopRightRadius: 7 }}>
                                        <div className="d-flex align-items-center flex-wrap gap-2">
                                            <span className="hm-tag hm-tag-dark" style={{ background: 'rgba(91,71,68,.16)', color: 'var(--hm-brass-2)' }}>#{o.id}</span>
                                            <b>{firstItem.n || 'Pesanan'}</b>
                                            <span className="hm-mono" style={{ fontSize: 11, color: idx === 0 ? 'rgba(255,255,255,.55)' : '#64634f' }}>
                                                <i className="fas fa-calendar mr-1" /> {o.tgl} · Size EU {firstItem.size || '—'}
                                            </span>
                                        </div>
                                        <span className="hm-tag" style={{ background: 'rgba(91,71,68,.2)', color: 'var(--hm-brass-2)', borderColor: 'rgba(91,71,68,.5)' }}>
                                            <i className="fas fa-clock" /> {o.cancelled ? 'Dibatalkan' : o.payment_status === 'pending' ? 'Menunggu DP' : o.payment_status === 'dp_paid' ? 'DP Dibayar' : o.payment_status === 'paid' ? 'Lunas' : stageLabel}
                                        </span>
                                        <a href={`/orders/${o.order_id}/invoice`} target="_blank" rel="noopener noreferrer" className="hm-tag" style={{ background: 'rgba(91,71,68,.2)', color: 'var(--hm-brass-2)', borderColor: 'rgba(91,71,68,.5)', textDecoration: 'none' }}>
                                            <i className="fas fa-file-invoice" /> Invoice
                                        </a>
                                    </div>
                                    <div className="p-4">
                                        <details className="atelier-order-details"><summary>Detail pesanan · {orderItems.length} item</summary><div>{orderItems.map((item, index) => <div className="atelier-spec-row" key={index}><strong>{item.n}</strong><span>EU {item.size} · {item.qty} pasang · {fmt(item.price)}</span></div>)}</div></details>
                                        <div className="row">
                                            <div className="col-lg-7 mb-4">
                                                <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
                                                    <span className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', color: '#64634f', textTransform: 'uppercase' }}>
                                                        <i className="fas fa-diagram-project mr-1" /> Timeline Produksi
                                                    </span>
                                                    <span className="hm-tag">Dibuat {o.tgl}</span>
                                                    {tracking.stage_updated_at && <span className="hm-tag">Update {fmtDate(tracking.stage_updated_at)}</span>}
                                                </div>

                                                {steps.length === 0 ? (
                                                    <p className="hm-panel p-3" style={{ fontSize: 13, color: '#64634f' }}>Timeline produksi belum tersedia.</p>
                                                ) : steps.map((s, si) => (
                                                    <div key={s.key || s.label} className="d-flex align-items-center justify-content-between p-2 mb-1"
                                                        style={{
                                                            borderRadius: 6,
                                                            background: s.status === 'active' ? 'rgba(91,71,68,.12)' : 'transparent',
                                                            border: s.status === 'active' ? '1px solid rgba(91,71,68,.45)' : '1px solid transparent',
                                                        }}>
                                                        <div className="d-flex align-items-center gap-3">
                                                            <span className="d-inline-flex align-items-center justify-content-center hm-mono"
                                                                style={{
                                                                    width: 26, height: 26, borderRadius: '50%', fontSize: 11,
                                                                    background: s.status === 'done' ? '#4c6338' : s.status === 'active' ? '#5b4744' : 'rgba(46,47,36,.12)',
                                                                    color: s.status === 'done' || s.status === 'active' ? '#fff' : '#64634f',
                                                                }}>
                                                                {s.status === 'done' ? <i className="fas fa-check" style={{ fontSize: 9 }} /> : si + 1}
                                                            </span>
                                                            <div>
                                                                <div style={{ fontSize: 13.5, fontWeight: s.status === 'active' ? 700 : 600 }}>{s.label}</div>
                                                                {s.status === 'active' && s.description && (
                                                                    <div style={{ fontSize: 11.5, color: '#64634f' }}>{s.description}</div>
                                                                )}
                                                            </div>
                                                        </div>
                                                        <StatusBadge s={s.status} />
                                                    </div>
                                                ))}

                                                <ShipmentPanel shipment={shipment} />

                                                {o.demo?.enabled && (
                                                    <div className="mt-3 p-3" style={{ background: '#faf8f4', border: '1px solid rgba(91,71,68,.28)', borderRadius: 8 }}>
                                                        <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', textTransform: 'uppercase', color: '#8a6a1f' }}>
                                                            <i className="fas fa-flask mr-1" /> Mode demo presentasi
                                                        </div>
                                                        <p style={{ fontSize: 12.5, color: '#64634f', margin: '6px 0 10px' }}>
                                                            Tombol ini hanya untuk memperlihatkan alur produksi dan pengiriman ke client. Tidak memanggil kurir atau Midtrans.
                                                        </p>
                                                        <button
                                                            type="button"
                                                            className="hm-btn hm-btn-outline-dark"
                                                            style={{ padding: '9px 14px', fontSize: 12 }}
                                                            disabled={o.payment_status === 'pending' || demoAdvancing === o.order_id || ['delivered', 'returned'].includes(o.stage)}
                                                            onClick={() => advanceDemo(o)}
                                                        >
                                                            <i className={`fas ${demoAdvancing === o.order_id ? 'fa-spinner fa-spin' : 'fa-forward'}`} />
                                                            {o.payment_status === 'pending'
                                                                ? 'Bayar DP dulu untuk memulai'
                                                                : ['delivered', 'returned'].includes(o.stage)
                                                                    ? 'Alur demo selesai'
                                                                    : demoAdvancing === o.order_id
                                                                        ? 'Memproses...'
                                                                        : 'Simulasikan langkah berikutnya'}
                                                        </button>
                                                    </div>
                                                )}

                                                <div className="mt-4 p-3" style={{ background: '#eef5fb', borderRadius: 8, fontSize: 13 }}>
                                                    <i className="fas fa-clock mr-1" style={{ color: '#3a7ca5' }} />
                                                    {o.payment_status === 'pending'
                                                        ? 'Pesanan dibuat. Selesaikan pembayaran DP untuk memulai produksi.'
                                                        : shipment?.tracking_number
                                                            ? 'Pesanan sudah dikirim. Gunakan nomor resi di atas untuk memantau posisi paket.'
                                                            : 'Pembayaran diterima, pesanan sedang diproses di workshop.'}
                                                </div>
                                            </div>

                                            <div className="col-lg-5">
                                                <div className="hm-panel p-0 mb-3" style={{ boxShadow: 'none' }}>
                                                    <div className="p-3" style={{ background: 'rgba(91,71,68,.1)', borderTopLeftRadius: 7, borderTopRightRadius: 7, fontWeight: 800 }}>
                                                        <i className="fas fa-sack-dollar mr-2" style={{ color: '#5b4744' }} />Tagihan & Pelunasan
                                                    </div>
                                                    <div className="p-3" style={{ fontSize: 13.5 }}>
                                                        <div className="d-flex justify-content-between py-2" style={{ borderBottom: '1px solid rgba(46,47,36,.06)' }}>
                                                            <span>Total Tagihan</span><b>{fmt(o.tagihan.total)}</b>
                                                        </div>
                                                        <div className="d-flex justify-content-between py-2" style={{ borderBottom: '1px solid rgba(46,47,36,.06)' }}>
                                                            <span>DP {o.tagihan.total ? Math.round(o.tagihan.dp / o.tagihan.total * 100) : 0}% {['dp_paid', 'paid'].includes(o.payment_status) && <i className="fas fa-check ml-1" style={{ color: '#4c6338', fontSize: 10 }} />}</span>
                                                            <b style={{ color: '#4c6338' }}>{fmt(o.tagihan.dp)}</b>
                                                        </div>
                                                        <div className="d-flex justify-content-between py-2">
                                                            <span className="font-weight-bold">Sisa Pelunasan</span>
                                                            <b style={{ color: o.tagihan.lunas ? '#4c6338' : '#b7410e', fontSize: 17 }}>{fmt(o.tagihan.pelunasan_sisa)}</b>
                                                        </div>
                                                        {payError && <div className="mt-2" style={{ fontSize: 12, color: '#b7410e' }}><i className="fas fa-circle-exclamation mr-1" />{payError}</div>}

                                                        {!o.tagihan.lunas && (
                                                            <div className="mt-3 d-grid" style={{ gap: 8 }}>
                                                                {o.payment?.can_pay_dp && (
                                                                    o.payment?.pending_url
                                                                        ? <a href={o.payment.pending_url} className="hm-btn hm-btn-gold" style={{ padding: '10px 14px', fontSize: 12.5 }}><i className="fas fa-arrow-up-right-from-square" /> Lanjutkan Pembayaran DP</a>
                                                                        : <button type="button" className="hm-btn hm-btn-gold" style={{ padding: '10px 14px', fontSize: 12.5 }} disabled={paying === `${o.order_id}-dp`} onClick={() => startPayment(o, 'dp')}>
                                                                            <i className="fas fa-wallet" /> {paying === `${o.order_id}-dp` ? 'Menyiapkan…' : `Bayar DP ${fmt(o.payment?.dp_amount ?? o.tagihan.dp)}`}
                                                                        </button>
                                                                )}
                                                                {o.payment?.can_pay_settlement && (
                                                                    o.payment?.pending_url
                                                                        ? <a href={o.payment.pending_url} className="hm-btn hm-btn-outline-dark" style={{ padding: '10px 14px', fontSize: 12.5 }}><i className="fas fa-arrow-up-right-from-square" /> Lanjutkan Pelunasan</a>
                                                                        : <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '10px 14px', fontSize: 12.5 }} disabled={paying === `${o.order_id}-settlement`} onClick={() => startPayment(o, 'settlement')}>
                                                                            <i className="fas fa-money-check-dollar" /> {paying === `${o.order_id}-settlement` ? 'Menyiapkan…' : `Lunasi ${fmt(o.payment?.settlement_amount ?? o.tagihan.pelunasan_sisa)}`}
                                                                        </button>
                                                                )}
                                                                {!o.payment?.can_pay_dp && !o.payment?.can_pay_settlement && (
                                                                    <div className="hm-mono" style={{ fontSize: 11, color: '#64634f' }}>
                                                                        {o.cancelled
                                                                            ? `Pesanan dibatalkan${o.cancel_reason ? `: ${o.cancel_reason}` : '.'}`
                                                                            : o.payment_status === 'paid'
                                                                                ? 'Pembayaran lunas.'
                                                                                : o.payment_status === 'dp_paid' && !o.payment?.settlement_unlocked
                                                                                    ? 'Pelunasan dibuka saat pesanan siap dikirim.'
                                                                                    : 'Pembayaran online belum tersedia. Hubungi admin untuk instruksi.'}
                                                                    </div>
                                                                )}
                                                                {o.payment_status === 'pending' && !o.cancelled && (
                                                                    <button
                                                                        type="button"
                                                                        className="btn btn-link p-0 text-left"
                                                                        style={{ fontSize: 12, color: '#9a360c', textDecoration: 'underline' }}
                                                                        disabled={cancelling === o.order_id}
                                                                        onClick={() => cancelOrder(o)}
                                                                    >
                                                                        {cancelling === o.order_id ? 'Membatalkan...' : 'Batalkan pesanan'}
                                                                    </button>
                                                                )}
                                                            </div>
                                                        )}

                                                        {o.payments?.length > 0 && (
                                                            <div className="mt-3" style={{ borderTop: '1px solid rgba(46,47,36,.08)', paddingTop: 10 }}>
                                                                <div className="hm-mono mb-1" style={{ fontSize: 10, letterSpacing: '.1em', textTransform: 'uppercase', color: '#64634f' }}>Riwayat Pembayaran</div>
                                                                {o.payments.map((p) => (
                                                                    <div key={p.id} className="d-flex justify-content-between" style={{ fontSize: 11.5, padding: '3px 0' }}>
                                                                        <span>{p.type === 'dp' ? 'DP' : 'Pelunasan'} · {paymentStatusLabel(p.status)}</span>
                                                                        <span>{fmt(p.amount)}{p.paid_at ? ` · ${fmtDate(p.paid_at)}` : ''}</span>
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="hm-panel p-3"><b><i className="fas fa-shield-halved mr-2" style={{ color: '#5b4744' }} />Garansi</b><div style={{ fontSize: 12.5, color: '#64634f' }} className="mt-2">Garansi dapat diajukan setelah pesanan selesai dan diterima. <Link href="/sketch/warranty" style={{ color: '#5b4744', fontWeight: 700 }}>Baca ketentuan</Link>.</div></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Reveal>
                        );
                    })}

                    {liveMeta && (
                        <p className="hm-mono mt-4" style={{ fontSize: 10.5, color: '#64634f' }}>
                            <i className="fas fa-circle-info mr-1" />
                            Sumber tracking: {liveMeta.provider === 'manual' ? 'input manual admin' : liveMeta.provider}
                            {liveMeta.auto_sync ? ' · sinkron otomatis aktif' : ' · sinkron otomatis belum aktif'}
                        </p>
                    )}
                </div>
            </section>
        </SketchLayout>
    );
}
