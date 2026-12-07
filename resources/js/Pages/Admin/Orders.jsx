/** resources/js/Pages/Admin/Orders.jsx
 * Halaman admin Pesanan & Pengiriman: kelola tahap produksi, pembayaran (DP/pelunasan), data pengiriman, status, dan riwayat pelacakan tiap order.
 */
import { useEffect, useMemo, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';

const fmtRp = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);
// Memformat angka ke Rupiah (IDR) tanpa desimal untuk ditampilkan di kartu order.

const fmtDate = (iso) => {
// Memformat tanggal ISO menjadi string lokal Indonesia (id-ID); balas '—' bila kosong/tak valid.
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '—';
    return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
// Ambil CSRF token dari meta tag untuk header request tulis (POST).

const JSON_HEADERS = () => ({
// Header standar request JSON + CSRF untuk semua aksi admin di halaman ini.
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrfToken(),
});

const STAGE_STYLE = {
// Peta warna badge tiap tahap pengiriman; tahap tak dikenal memakai DEFAULT_STAGE.
    delivered: { bg: 'rgba(74,124,89,.14)', border: 'rgba(74,124,89,.4)', color: '#3d6b4b' },
    returned: { bg: 'rgba(183,65,14,.12)', border: 'rgba(183,65,14,.35)', color: '#b7410e' },
    shipped: { bg: 'rgba(56,89,138,.12)', border: 'rgba(56,89,138,.35)', color: '#38598a' },
    ready_to_ship: { bg: 'rgba(138,106,31,.14)', border: 'rgba(138,106,31,.4)', color: '#8a6a1f' },
};
const DEFAULT_STAGE = { bg: 'rgba(91,71,68,.12)', border: 'rgba(91,71,68,.3)', color: '#5b4744' };

/** Tag badge berwarna untuk satu tahap pengiriman order.
 * 
 * @param {{stage: string, label: string}} props - Kode tahap & teks label.
 * @returns {JSX.Element}
 */
function StageTag({ stage, label }) {
    const style = STAGE_STYLE[stage] || DEFAULT_STAGE;
    return (
        <span className="hm-tag" style={{ background: style.bg, borderColor: style.border, color: style.color }}>
            {label}
        </span>
    );
}

/** Panel notifikasi ringkas (sukses/gagal).
 * 
 * @param {{type?: 'ok'|'error', children: any}} props - Tipe notifikasi & isi pesan.
 * @returns {JSX.Element|null} Null bila tidak ada pesan.
 */
function Notice({ type = 'ok', children }) {
    if (!children) return null;
    const danger = type === 'error';
    return (
        <div
            role="status"
            className="mb-3 px-3 py-2"
            style={{
                borderRadius: 6,
                fontSize: 13,
                background: danger ? 'rgba(183,65,14,.1)' : 'rgba(74,124,89,.12)',
                border: `1px solid ${danger ? 'rgba(183,65,14,.35)' : 'rgba(74,124,89,.35)'}`,
                color: danger ? '#b7410e' : '#3d6b4b',
            }}
        >
            <i className={`fas ${danger ? 'fa-circle-exclamation' : 'fa-circle-check'} mr-2`} />
            {children}
        </div>
    );
}

/** Wrapper field form: label + kontrol + pesan error validasi.
 * 
 * @param {{id: string, label: string, children: any, error?: string}} props
 * @returns {JSX.Element}
 */
function Field({ id, label, children, error }) {
    return (
        <div className="form-group mb-2">
            <label htmlFor={id} className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>
                {label}
            </label>
            {children}
            {error && <div style={{ fontSize: 11.5, color: '#b7410e', marginTop: 3 }}>{error}</div>}
        </div>
    );
}

/** Submit JSON ke endpoint admin; error validasi 422 dipetakan ke field. */
/** Custom hook untuk submit JSON ke endpoint admin.
 * Mengelola status processing, error global, dan error validasi per field.
 * 
 * @param {Function} onSaved - Dipanggil saat request sukses, membawa pesan.
 * @returns {{submit: Function, processing: boolean, errors: Object, error: string}}
 */
function useSubmit(onSaved) {
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState({});
    const [error, setError] = useState('');

    const submit = async (url, payload) => {
    // submit(url, payload): kirim POST JSON; respons 422 dipetakan ke `errors`, lainnya ke `error`.
        setProcessing(true);
        setErrors({});
        setError('');

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: JSON_HEADERS(),
                body: JSON.stringify(payload),
            });
            const body = await response.json().catch(() => ({}));

            if (!response.ok) {
                setErrors(body.errors || {});
                setError(body.message || 'Gagal menyimpan. Coba lagi.');
                return false;
            }

            onSaved?.(body.message || 'Tersimpan.');
            return true;
        } catch (e) {
            setError('Tidak bisa menghubungi server.');
            return false;
        } finally {
            setProcessing(false);
        }
    };

    return { submit, processing, errors, error };
}

/** Form data pengiriman: pilih kurir, layanan, nomor resi, dan biaya kirim.
 * 
 * @param {{order: Object, couriers: Array, onSaved: Function}} props
 * @returns {JSX.Element}
 */
function ShipmentForm({ order, couriers, onSaved }) {
    const shipment = order.shipment;
    const [values, setValues] = useState({
        courier: shipment?.courier || 'jne',
        service: shipment?.service || '',
        tracking_number: shipment?.tracking_number || '',
        shipping_cost: '',
    });
    const { submit, processing, errors, error } = useSubmit(onSaved);
    const set = (key, value) => setValues((current) => ({ ...current, [key]: value }));

    const onSubmit = async (e) => {
    // Kirim data pengiriman; bersihkan kolom biaya kirim bila berhasil disimpan.
        e.preventDefault();
        const ok = await submit(`/admin/orders/${order.id}/shipment`, values);
        if (ok) set('shipping_cost', '');
    };

    return (
        <form onSubmit={onSubmit}>
            <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.14em', textTransform: 'uppercase', color: '#64634f' }}>
                <i className="fas fa-truck-fast mr-1" /> Data pengiriman
            </div>
            {error && <Notice type="error">{error}</Notice>}
            <div className="row">
                <div className="col-sm-6 col-lg-3">
                    <Field id={`courier-${order.id}`} label="Kurir" error={errors.courier?.[0]}>
                        <select id={`courier-${order.id}`} className="form-control" value={values.courier} onChange={(e) => set('courier', e.target.value)}>
                            {couriers.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
                        </select>
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3">
                    <Field id={`service-${order.id}`} label="Layanan" error={errors.service?.[0]}>
                        <input id={`service-${order.id}`} className="form-control" placeholder="REG" maxLength={12} value={values.service} onChange={(e) => set('service', e.target.value)} />
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3">
                    <Field id={`resi-${order.id}`} label="Nomor resi" error={errors.tracking_number?.[0]}>
                        <input id={`resi-${order.id}`} className="form-control hm-mono" placeholder="JNE123456789" maxLength={40} value={values.tracking_number} onChange={(e) => set('tracking_number', e.target.value)} />
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3">
                    <Field id={`cost-${order.id}`} label="Biaya kirim (opsional)" error={errors.shipping_cost?.[0]}>
                        <input id={`cost-${order.id}`} type="number" min="0" className="form-control" placeholder="18000" value={values.shipping_cost} onChange={(e) => set('shipping_cost', e.target.value)} />
                    </Field>
                </div>
            </div>
            <button type="submit" className="hm-btn hm-btn-outline-dark" style={{ padding: '8px 16px', fontSize: 12 }} disabled={processing}>
                <i className="fas fa-floppy-disk mr-1" /> {processing ? 'Menyimpan…' : 'Simpan pengiriman'}
            </button>
        </form>
    );
}

/** Form pencatatan status & riwayat pelacakan sebuah pengiriman.
 * Nonaktif sampai data pengiriman (kurir & resi) tersimpan.
 * 
 * @param {{order: Object, statuses: Array, onSaved: Function}} props
 * @returns {JSX.Element}
 */
function StatusForm({ order, statuses, onSaved }) {
    const [values, setValues] = useState({ status: order.shipment?.status || 'picked_up', note: '', location: '' });
    const { submit, processing, errors, error } = useSubmit(onSaved);
    const disabled = !order.shipment || processing;
    const set = (key, value) => setValues((current) => ({ ...current, [key]: value }));

    const onSubmit = async (e) => {
    // Simpan status; kosongkan catatan & lokasi setelah berhasil.
        e.preventDefault();
        const ok = await submit(`/admin/orders/${order.id}/status`, values);
        if (ok) setValues((current) => ({ ...current, note: '', location: '' }));
    };

    return (
        <form onSubmit={onSubmit}>
            <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.14em', textTransform: 'uppercase', color: '#64634f' }}>
                <i className="fas fa-location-dot mr-1" /> Status & riwayat
            </div>
            {error && <Notice type="error">{error}</Notice>}
            {!order.shipment && (
                <div className="mb-2" style={{ fontSize: 11.5, color: '#8a6a1f' }}>
                    <i className="fas fa-circle-info mr-1" /> Simpan kurir & resi dulu.
                </div>
            )}
            <div className="row">
                <div className="col-sm-6 col-lg-3">
                    <Field id={`status-${order.id}`} label="Status" error={errors.status?.[0]}>
                        <select id={`status-${order.id}`} className="form-control" disabled={disabled} value={values.status} onChange={(e) => set('status', e.target.value)}>
                            {statuses.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
                        </select>
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3">
                    <Field id={`note-${order.id}`} label="Keterangan" error={errors.note?.[0]}>
                        <input id={`note-${order.id}`} className="form-control" maxLength={255} disabled={disabled} value={values.note} onChange={(e) => set('note', e.target.value)} />
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3">
                    <Field id={`location-${order.id}`} label="Lokasi" error={errors.location?.[0]}>
                        <input id={`location-${order.id}`} className="form-control" maxLength={255} disabled={disabled} value={values.location} onChange={(e) => set('location', e.target.value)} />
                    </Field>
                </div>
                <div className="col-sm-6 col-lg-3 d-flex align-items-end">
                    <button type="submit" className="hm-btn hm-btn-outline-dark mb-2" style={{ padding: '8px 16px', fontSize: 12 }} disabled={disabled}>
                        <i className="fas fa-plus mr-1" /> Catat status
                    </button>
                </div>
            </div>
        </form>
    );
}

/** Form update tahap produksi order.
 * 
 * @param {{order: Object, stages: Array, onSaved: Function}} props
 * @returns {JSX.Element}
 */
function StageForm({ order, stages, onSaved }) {
    const [stage, setStage] = useState(order.stage);
    const { submit, processing, errors, error } = useSubmit(onSaved);

    const onSubmit = async (e) => {
    // Kirim tahap produksi terpilih ke endpoint stage.
        e.preventDefault();
        await submit(`/admin/orders/${order.id}/stage`, { stage });
    };

    return (
        <form onSubmit={onSubmit}>
            {error && <Notice type="error">{error}</Notice>}
            <div className="d-flex align-items-end" style={{ gap: 8, flexWrap: 'wrap' }}>
                <div className="form-group mb-0" style={{ minWidth: 220 }}>
                    <label htmlFor={`stage-${order.id}`} className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>
                        Tahap produksi
                    </label>
                    <select id={`stage-${order.id}`} className="form-control" value={stage} onChange={(e) => setStage(e.target.value)}>
                        {stages.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
                    </select>
                    {errors.stage?.[0] && <div style={{ fontSize: 11.5, color: '#b7410e', marginTop: 3 }}>{errors.stage[0]}</div>}
                </div>
                <button type="submit" className="hm-btn hm-btn-outline-dark" style={{ padding: '8px 16px', fontSize: 12 }} disabled={processing}>
                    <i className="fas fa-arrow-right mr-1" /> Update
                </button>
            </div>
        </form>
    );
}

/** Panel pembayaran: tampilkan DP, sisa, dan tombol tandai lunas (DP/pelunasan).
 * 
 * @param {{order: Object, onSaved: Function}} props
 * @returns {JSX.Element}
 */
function PaymentPanel({ order, onSaved }) {
    const { submit, processing, error } = useSubmit(onSaved);
    const [note, setNote] = useState('');
    const settlement = Math.max(0, Number(order.total || 0) - Number(order.dp_amount || 0));
    const paid = order.payment_status === 'paid';
    const dpPaid = order.payment_status === 'dp_paid';
    const label = paid ? 'Lunas' : dpPaid ? 'DP dibayar' : 'Menunggu DP';

    const mark = async (type) => {
    // mark(type): konfirmasi nominal lalu tandai DP atau pelunasan sebagai lunas.
        const amount = type === 'dp' ? Number(order.dp_amount || 0) : settlement;
        if (!window.confirm(`Tandai ${type === 'dp' ? 'DP' : 'pelunasan'} ${fmtRp(amount)} sebagai lunas?`)) return;
        await submit(`/admin/orders/${order.id}/payments/mark-paid`, { type, note });
    };

    return (
        <div className="mt-3 p-3" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8 }}>
            <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.14em', textTransform: 'uppercase', color: '#64634f' }}>
                <i className="fas fa-sack-dollar mr-1" /> Pembayaran · {label}
            </div>
            {error && <Notice type="error">{error}</Notice>}
            <div className="d-flex flex-wrap" style={{ gap: 16, fontSize: 12.5 }}>
                <span>Total <b>{fmtRp(order.total)}</b></span>
                <span>DP <b>{fmtRp(order.dp_amount)}</b></span>
                <span>Sisa <b>{fmtRp(paid ? 0 : settlement)}</b></span>
            </div>
            {!paid && (
                <div className="d-flex flex-wrap align-items-end mt-2" style={{ gap: 8 }}>
                    <div className="form-group mb-0" style={{ minWidth: 220, flex: '1 1 220px' }}>
                        <label htmlFor={`pay-note-${order.id}`} className="mb-1" style={{ fontSize: 11, color: '#64634f' }}>Catatan (opsional)</label>
                        <input id={`pay-note-${order.id}`} className="form-control" maxLength={500} value={note} onChange={(e) => setNote(e.target.value)} placeholder="Nomor referensi / bukti transfer" />
                    </div>
                    {!dpPaid && (
                        <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '8px 16px', fontSize: 12 }} disabled={processing} onClick={() => mark('dp')}>
                            <i className="fas fa-check mr-1" /> Tandai DP lunas
                        </button>
                    )}
                    {dpPaid && (
                        <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '8px 16px', fontSize: 12 }} disabled={processing} onClick={() => mark('settlement')}>
                            <i className="fas fa-check mr-1" /> Tandai pelunasan lunas
                        </button>
                    )}
                </div>
            )}
        </div>
    );
}

/** Kartu ringkas satu order yang bisa dibentangkan untuk dikelola.
 * Menampilkan tahap, status bayar, resi, data fit/foto kaki, serta seluruh form kelola.
 * 
 * @param {{order: Object, options: Object, onSaved: Function}} props
 * @returns {JSX.Element}
 */
function OrderCard({ order, options, onSaved }) {
    const [open, setOpen] = useState(false);
    const shipment = order.shipment;
    const qty = order.items.reduce((sum, item) => sum + Number(item.qty || 0), 0);

    return (
        <div className="hm-panel p-0 mb-3" style={{ background: '#fffdf9', boxShadow: 'none', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8 }}>
            <div className="p-3 d-flex flex-wrap justify-content-between align-items-center" style={{ gap: 10 }}>
                <div>
                    <div className="d-flex align-items-center" style={{ gap: 8, flexWrap: 'wrap' }}>
                        <b className="hm-mono" style={{ fontSize: 13 }}>{order.number}</b>
                        <StageTag stage={order.stage} label={order.stage_label} />
                        <span className="hm-tag" style={{ color: order.payment_status === 'paid' ? '#3d6b4b' : order.payment_status === 'dp_paid' ? '#38598a' : '#8a6a1f' }}>
                            {order.payment_status === 'paid' ? 'Lunas' : order.payment_status === 'dp_paid' ? 'DP dibayar' : 'Belum lunas'}
                        </span>
                        {shipment?.tracking_number && (
                            <span className="hm-tag hm-mono" style={{ fontSize: 10.5, letterSpacing: '.04em' }}>
                                {shipment.courier_label} · {shipment.tracking_number}
                            </span>
                        )}
                    </div>
                    <div style={{ fontSize: 12, color: '#64634f', marginTop: 4 }}>
                        {order.customer.name} · {order.customer.city || '—'} · {order.created_at || '—'} · {qty} pasang · {fmtRp(order.total)}
                    </div>
                </div>
                <button
                    type="button"
                    className="hm-btn hm-btn-outline-dark"
                    style={{ padding: '7px 14px', fontSize: 11.5 }}
                    aria-expanded={open}
                    aria-controls={`order-detail-${order.id}`}
                    onClick={() => setOpen((v) => !v)}
                >
                    <i className={`fas ${open ? 'fa-chevron-up' : 'fa-sliders'} mr-1`} /> {open ? 'Tutup' : 'Kelola'}
                </button>
            </div>

            {open && (
                <div id={`order-detail-${order.id}`} className="p-3" style={{ borderTop: '1px solid rgba(46,47,36,.08)', background: 'rgba(243,238,225,.45)' }}>
                    <StageForm order={order} stages={options.stages} onSaved={onSaved} />

                    <PaymentPanel order={order} onSaved={onSaved} />

                    {order.items.some((item) => item.fit || item.foot_photo_url || item.fit_notes) && (
                        <div className="mt-3 p-3" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8 }}>
                            <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.14em', textTransform: 'uppercase', color: '#64634f' }}>
                                <i className="fas fa-ruler mr-1" /> Data fit & foto kaki
                            </div>
                            {order.items.filter((item) => item.fit || item.foot_photo_url || item.fit_notes).map((item) => (
                                <div key={item.id} className="mb-2" style={{ fontSize: 12.5 }}>
                                    <b>{item.name} · EU {item.size}</b>
                                    <div className="d-flex flex-wrap mt-1" style={{ gap: 10 }}>
                                        {item.fit && Object.entries(item.fit)
                                            .filter(([key, value]) => key !== 'foot_photo_path' && value !== '' && value !== null)
                                            .map(([key, value]) => (
                                                <span key={key} className="hm-tag" style={{ fontSize: 10.5 }}>
                                                    {key.replaceAll('_', ' ')}: {value}
                                                </span>
                                            ))}
                                        {item.foot_photo_url && (
                                            <a href={item.foot_photo_url} target="_blank" rel="noreferrer" className="hm-btn hm-btn-outline-dark" style={{ padding: '4px 10px', fontSize: 10.5 }}>
                                                <i className="fas fa-image mr-1" /> Lihat foto kaki
                                            </a>
                                        )}
                                    </div>
                                    {item.fit_notes && <div className="mt-1" style={{ color: '#64634f' }}>Catatan: {item.fit_notes}</div>}
                                </div>
                            ))}
                            <div className="hm-mono" style={{ fontSize: 10, color: '#8a6a1f' }}>
                                Foto privat — hanya untuk kebutuhan produksi.
                            </div>
                        </div>
                    )}

                    <hr style={{ borderColor: 'rgba(46,47,36,.1)' }} />
                    <ShipmentForm order={order} couriers={options.couriers} onSaved={onSaved} />
                    <hr style={{ borderColor: 'rgba(46,47,36,.1)' }} />
                    <StatusForm order={order} statuses={options.statuses} onSaved={onSaved} />

                    {shipment?.events?.length > 0 && (
                        <div className="mt-3">
                            <div className="hm-mono mb-2" style={{ fontSize: 10.5, letterSpacing: '.14em', textTransform: 'uppercase', color: '#64634f' }}>
                                Riwayat pelacakan
                            </div>
                            <ol className="list-unstyled mb-0" style={{ fontSize: 12, borderLeft: '2px solid rgba(46,47,36,.12)', paddingLeft: 14 }}>
                                {shipment.events.slice(0, 6).map((ev, i) => (
                                    <li key={`${ev.occurred_at}-${i}`} className="mb-2" style={{ position: 'relative' }}>
                                        <span aria-hidden="true" style={{ position: 'absolute', left: -21, top: 5, width: 8, height: 8, borderRadius: '50%', background: i === 0 ? '#5b4744' : 'rgba(46,47,36,.25)' }} />
                                        <div style={{ fontWeight: 600 }}>{ev.description}</div>
                                        <div className="hm-mono" style={{ fontSize: 10.5, color: '#64634f' }}>
                                            {fmtDate(ev.occurred_at)}{ev.location ? ` · ${ev.location}` : ''}
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

/** Halaman admin Pesanan & Pengiriman.
 * Memuat daftar order, filter pencarian/tahap, paginasi, dan statistik ringkas.
 * 
 * @param {Object} [props] - `orders`, `options`, `tracking_meta`, `me`, `flash` bila tersedia dari server.
 * @returns {JSX.Element}
 */
export default function AdminOrders(props = {}) {
    const pageProps = usePage().props || {};
    const hasProps = Array.isArray(props.orders);

    const [data, setData] = useState(hasProps ? {
        orders: props.orders,
        options: props.options,
        tracking_meta: props.tracking_meta,
        me: props.me || pageProps.auth?.user || null,
    } : null);
    const [loadError, setLoadError] = useState('');
    const [loading, setLoading] = useState(!hasProps);
    const [notice, setNotice] = useState({ type: 'ok', text: props.flash?.success || pageProps.flash?.success || '' });
    const [query, setQuery] = useState('');
    const [stageFilter, setStageFilter] = useState('all');
    const [page, setPage] = useState(1);

    const load = async (overrides = {}) => {
    // load(): ambil daftar order dari API dengan parameter pencarian, filter tahap, dan halaman.
        setLoading(true);
        setLoadError('');

        const q = (overrides.q ?? query).trim();
        const stage = overrides.stage ?? stageFilter;
        const currentPage = overrides.page ?? page;
        const params = new URLSearchParams();

        if (q !== '') params.set('q', q);
        if (stage !== 'all') params.set('stage', stage);
        if (currentPage > 1) params.set('page', String(currentPage));

        try {
            const response = await fetch(`/admin/orders${params.toString() ? `?${params}` : ''}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (response.status === 401) {
                setLoadError('auth');
                return;
            }
            if (response.status === 403) {
                setLoadError('forbidden');
                return;
            }
            if (!response.ok) {
                setLoadError('server');
                return;
            }

            setData(await response.json());
        } catch (e) {
            setLoadError('server');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
    // Muat data saat mount bila tanpa props server; bila ada props, debounce reload 350ms saat filter berubah.
        if (!hasProps) {
            load();
            return undefined;
        }

        const timer = window.setTimeout(() => load({ page }), 350);
        return () => window.clearTimeout(timer);
    }, [hasProps, query, stageFilter, page]);

    const onSaved = (message) => {
    // onSaved(): tampilkan notifikasi sukses lalu segarkan daftar order.
        setNotice({ type: 'ok', text: message });
        load();
    };

    const logout = async () => {
    // logout(): POST /logout lalu arahkan ke beranda toko.
        try {
            await fetch('/logout', { method: 'POST', credentials: 'same-origin', headers: JSON_HEADERS() });
        } finally {
            window.location.href = '/sketch/home';
        }
    };

    const orders = data?.orders || [];
    const options = data?.options || { stages: [], couriers: [], statuses: [] };

    const visible = useMemo(() => {
    // Filter sisi klien: cocokkan tahap terpilih dan kata kunci pada nomor invoice, nama, atau resi.
        const q = query.trim().toLowerCase();
        return orders.filter((order) => {
            const matchStage = stageFilter === 'all' || order.stage === stageFilter;
            const matchQuery = !q
                || order.number.toLowerCase().includes(q)
                || (order.customer.name || '').toLowerCase().includes(q)
                || (order.shipment?.tracking_number || '').toLowerCase().includes(q);
            return matchStage && matchQuery;
        });
    }, [orders, query, stageFilter]);

    const stats = data?.stats ? [
    // Statistik ringkas: total order serta hitungan per tahap utama.
        ['Total order', data.stats.total, '#2e2f24'],
        ['Siap kirim', data.stats.ready_to_ship, '#8a6a1f'],
        ['Dikirim', data.stats.shipped, '#38598a'],
        ['Selesai', data.stats.delivered, '#3d6b4b'],
    ] : [
        ['Total order', orders.length, '#2e2f24'],
        ['Siap kirim', orders.filter((o) => o.stage === 'ready_to_ship').length, '#8a6a1f'],
        ['Dikirim', orders.filter((o) => o.stage === 'shipped').length, '#38598a'],
        ['Selesai', orders.filter((o) => o.stage === 'delivered').length, '#3d6b4b'],
    ];
    const pagination = data?.pagination;

    return (
        <SketchLayout title="Admin — Pesanan & Pengiriman" active="Admin">
            <div style={{ minHeight: '100vh', background: '#f3eee1', color: '#2e2f24' }}>
                <header style={{ background: '#fffdf9', borderBottom: '1px solid rgba(46,47,36,.1)' }}>
                    <div className="hm-container py-3 d-flex flex-wrap justify-content-between align-items-center" style={{ gap: 12 }}>
                        <div>
                            <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.16em', textTransform: 'uppercase', color: '#64634f' }}>
                                <i className="fas fa-lock mr-1" /> Panel internal
                            </div>
                            <h1 className="hm-display mb-0" style={{ fontSize: 'clamp(20px,2.6vw,28px)', fontWeight: 800, letterSpacing: '-.02em' }}>
                                Pesanan & Pengiriman
                            </h1>
                        </div>
                        <div className="d-flex align-items-center" style={{ gap: 10 }}>
                            {data?.me?.name && <span style={{ fontSize: 12, color: '#64634f' }}>{data.me.name}</span>}
                            <a href="/admin/newsletter/export" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }}>
                                <i className="fas fa-download mr-1" /> Export newsletter
                            </a>
                            <Link href="/sketch/account/orders" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }}>
                                <i className="fas fa-arrow-left mr-1" /> Dashboard saya
                            </Link>
                            <Link href="/admin/products" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }}>
                                <i className="fas fa-shoe-prints mr-1" /> Produk
                            </Link>
                            <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }} onClick={logout}>
                                <i className="fas fa-right-from-bracket mr-1" /> Keluar
                            </button>
                        </div>
                    </div>
                </header>

                <div className="hm-container" style={{ paddingTop: 24, paddingBottom: 56 }}>
                    {loadError === 'auth' && (
                        <div className="text-center py-5" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.12)', borderRadius: 8 }}>
                            <i className="fas fa-user-lock mb-2" style={{ fontSize: 22, color: '#8a6a1f' }} />
                            <h2 className="hm-display" style={{ fontSize: 20 }}>Perlu masuk</h2>
                            <p style={{ fontSize: 13, color: '#64634f' }}>Silakan login dengan akun admin.</p>
                            <Link href="/login" className="hm-btn hm-btn-outline-dark">Masuk</Link>
                        </div>
                    )}

                    {loadError === 'forbidden' && (
                        <div className="text-center py-5" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.12)', borderRadius: 8 }}>
                            <i className="fas fa-ban mb-2" style={{ fontSize: 22, color: '#b7410e' }} />
                            <h2 className="hm-display" style={{ fontSize: 20 }}>Akses ditolak</h2>
                            <p style={{ fontSize: 13, color: '#64634f' }}>Akun ini bukan admin. Minta admin menjalankan <code>php artisan admin:make</code>.</p>
                        </div>
                    )}

                    {loadError === 'server' && (
                        <div className="text-center py-5" style={{ background: '#fffdf9', border: '1px solid rgba(183,65,14,.3)', borderRadius: 8 }}>
                            <i className="fas fa-plug-circle-xmark mb-2" style={{ fontSize: 22, color: '#b7410e' }} />
                            <h2 className="hm-display" style={{ fontSize: 20 }}>Server tidak merespons</h2>
                            <p style={{ fontSize: 13, color: '#64634f' }}>Pastikan Laravel berjalan, lalu coba lagi.</p>
                            <button type="button" className="hm-btn hm-btn-outline-dark" onClick={load}>Coba lagi</button>
                        </div>
                    )}

                    {loading && !data && (
                        <div className="text-center py-5 hm-mono" style={{ fontSize: 12, letterSpacing: '.1em', color: '#64634f' }}>
                            <i className="fas fa-circle-notch fa-spin mr-2" /> Memuat pesanan…
                        </div>
                    )}

                    {data && (
                        <>
                            <Notice type={notice.type}>{notice.text}</Notice>

                            <div className="row mb-4">
                                {stats.map(([label, value, color]) => (
                                    <div className="col-6 col-lg-3 mb-3" key={label}>
                                        <div className="p-3 h-100" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8 }}>
                                            <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', textTransform: 'uppercase', color: '#64634f' }}>{label}</div>
                                            <div className="hm-display" style={{ fontSize: 26, fontWeight: 800, color, lineHeight: 1.1 }}>{value}</div>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="d-flex flex-wrap align-items-end mb-3" style={{ gap: 10 }}>
                                <div className="form-group mb-0 flex-grow-1" style={{ minWidth: 220 }}>
                                    <label htmlFor="admin-search" className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>
                                        Cari invoice / nama / resi
                                    </label>
                                    <input id="admin-search" className="form-control" value={query} onChange={(e) => { setQuery(e.target.value); setPage(1); }} placeholder="INV/2026…" />
                                </div>
                                <div className="form-group mb-0" style={{ minWidth: 200 }}>
                                    <label htmlFor="admin-stage-filter" className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>
                                        Filter tahap
                                    </label>
                                    <select id="admin-stage-filter" className="form-control" value={stageFilter} onChange={(e) => { setStageFilter(e.target.value); setPage(1); }}>
                                        <option value="all">Semua tahap</option>
                                        {options.stages.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
                                    </select>
                                </div>
                            </div>

                            {visible.length === 0 && (
                                <div className="text-center py-5" style={{ background: '#fffdf9', border: '1px dashed rgba(46,47,36,.2)', borderRadius: 8, color: '#64634f', fontSize: 13 }}>
                                    <i className="fas fa-inbox mb-2" style={{ fontSize: 22 }} />
                                    <div>Tidak ada pesanan yang cocok dengan filter ini.</div>
                                </div>
                            )}

                            {visible.map((order) => <OrderCard key={order.id} order={order} options={options} onSaved={onSaved} />)}

                            {pagination && pagination.last_page > 1 && (
                                <div className="d-flex flex-wrap justify-content-between align-items-center p-3 mt-3" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8, gap: 8 }}>
                                    <span className="hm-mono" style={{ fontSize: 11, color: '#64634f' }}>
                                        {pagination.from || 0}–{pagination.to || 0} dari {pagination.total} pesanan
                                    </span>
                                    <div className="d-flex align-items-center" style={{ gap: 8 }}>
                                        <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '6px 12px', fontSize: 11.5 }} disabled={loading || pagination.current_page <= 1} onClick={() => setPage((value) => Math.max(1, value - 1))}>
                                            <i className="fas fa-arrow-left mr-1" /> Sebelumnya
                                        </button>
                                        <span style={{ fontSize: 12 }}>Halaman {pagination.current_page} / {pagination.last_page}</span>
                                        <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '6px 12px', fontSize: 11.5 }} disabled={loading || pagination.current_page >= pagination.last_page} onClick={() => setPage((value) => value + 1)}>
                                            Berikutnya <i className="fas fa-arrow-right ml-1" />
                                        </button>
                                    </div>
                                </div>
                            )}

                            <p className="hm-mono mt-4" style={{ fontSize: 10.5, letterSpacing: '.08em', color: '#8b8478' }}>
                                Provider tracking: {data.tracking_meta?.provider || 'manual'} · auto-sync: {data.tracking_meta?.auto_sync ? 'aktif' : 'nonaktif'}
                            </p>
                        </>
                    )}
                </div>
            </div>
        </SketchLayout>
    );
}
