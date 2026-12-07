/** resources/js/Pages/Admin/Products.jsx
 * Halaman admin Produk: daftar produk dengan pencarian & paginasi, plus form tambah/edit/hapus produk (termasuk path model GLB).
 */
import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';

const fmtRp = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);
// Memformat angka ke Rupiah (IDR) tanpa desimal.

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
// Ambil CSRF token dari meta tag untuk header request tulis.
const JSON_HEADERS = () => ({
// Header standar request JSON + CSRF untuk aksi admin produk.
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrfToken(),
});

const EMPTY = {
// Template kosong field form produk untuk mode tambah.
    slug: '',
    name: '',
    description: '',
    base_price: '',
    weight_grams: '',
    thumbnail: '',
    glb_model_path: '',
    published: true,
};

/** Panel notifikasi ringkas (sukses/gagal).
 * 
 * @param {{error?: boolean, children: any}} props
 * @returns {JSX.Element|null}
 */
function Notice({ error, children }) {
    if (!children) return null;
    return (
        <div role="status" className="px-3 py-2 mb-3" style={{ borderRadius: 6, fontSize: 13, background: error ? 'rgba(183,65,14,.1)' : 'rgba(74,124,89,.12)', border: `1px solid ${error ? 'rgba(183,65,14,.35)' : 'rgba(74,124,89,.35)'}`, color: error ? '#b7410e' : '#3d6b4b' }}>
            <i className={`fas ${error ? 'fa-circle-exclamation' : 'fa-circle-check'} mr-2`} />{children}
        </div>
    );
}

/** Halaman admin Produk.
 * Mengelola daftar produk, pencarian, paginasi, serta form tambah/edit/hapus.
 * 
 * @param {Object} props - `products`, `pagination`, `filters` opsional dari server.
 * @returns {JSX.Element}
 */
export default function Products({ products: initialProducts = null, pagination: initialPagination = null, filters = null }) {
    const [products, setProducts] = useState(initialProducts || []);
    const [pagination, setPagination] = useState(initialPagination);
    const [search, setSearch] = useState(filters?.q || '');
    const [page, setPage] = useState(initialPagination?.current_page || 1);
    const [form, setForm] = useState(null);
    const [errors, setErrors] = useState({});
    const [notice, setNotice] = useState('');
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(!initialProducts);
    const [busy, setBusy] = useState('');

    const load = async (nextPage = page, query = search) => {
    // load(): ambil daftar produk dari API berdasarkan halaman dan kata kunci pencarian.
        setLoading(true);
        setError('');
        try {
            const params = new URLSearchParams({ page: String(nextPage) });
            if (query.trim()) params.set('q', query.trim());
            const response = await fetch(`/admin/products?${params}`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(body.message || 'Gagal memuat produk.');
            setProducts(body.products || []);
            setPagination(body.pagination);
            setPage(nextPage);
        } catch (e) {
            setError(e.message);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
    // Muat produk saat mount bila server tidak mengirim data awal.
        if (!initialProducts) load(1, '');
    }, []);

    const setField = (key, value) => setForm((current) => ({ ...current, [key]: value }));
    // setField(): perbarui satu kolom pada state form produk.

    const submit = async (event) => {
    // submit(): simpan produk (POST bila baru, PUT bila edit); error validasi 422 dipetakan per field.
        event.preventDefault();
        setErrors({});
        setNotice('');
        setError('');

        const editing = Boolean(form.id);
        setBusy('form');
        try {
            const response = await fetch(editing ? `/admin/products/${form.id}` : '/admin/products', {
                method: editing ? 'PUT' : 'POST',
                credentials: 'same-origin',
                headers: JSON_HEADERS(),
                body: JSON.stringify(form),
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (body.errors) setErrors(Object.fromEntries(Object.entries(body.errors).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])));
                else setError(body.message || 'Gagal menyimpan produk.');
                return;
            }
            setNotice(body.message || 'Produk disimpan.');
            setForm(null);
            await load(page, search);
        } catch (e) {
            setError(e.message || 'Gagal menyimpan produk.');
        } finally {
            setBusy('');
        }
    };

    const remove = async (product) => {
    // remove(): konfirmasi lalu hapus produk, kemudian muat ulang daftar.
        if (!window.confirm(`Hapus produk "${product.name}"? Tindakan ini tidak bisa dibatalkan.`)) return;
        setBusy(`delete-${product.id}`);
        setNotice('');
        setError('');
        try {
            const response = await fetch(`/admin/products/${product.id}`, { method: 'DELETE', credentials: 'same-origin', headers: JSON_HEADERS() });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(body.message || 'Gagal menghapus produk.');
            setNotice(body.message || 'Produk dihapus.');
            await load(page, search);
        } catch (e) {
            setError(e.message);
        } finally {
            setBusy('');
        }
    };

    const logout = async () => {
    // logout(): POST /logout lalu arahkan ke beranda toko.
        await fetch('/logout', { method: 'POST', credentials: 'same-origin', headers: JSON_HEADERS() });
        window.location.assign('/sketch/home');
    };

    const field = (id, label, key, props = {}) => (
    // field(): helper render input form produk beserta pesan error-nya.
        <div className="form-group mb-2">
            <label htmlFor={id} className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>{label}</label>
            <input id={id} className="form-control" value={form?.[key] ?? ''} onChange={(e) => setField(key, e.target.value)} {...props} />
            {errors[key] && <div style={{ fontSize: 11.5, color: '#b7410e', marginTop: 3 }}>{errors[key]}</div>}
        </div>
    );

    return (
        <SketchLayout title="Admin — Produk" active="Admin">
            <div style={{ minHeight: '100vh', background: '#f3eee1', color: '#2e2f24' }}>
                <header style={{ background: '#fffdf9', borderBottom: '1px solid rgba(46,47,36,.1)' }}>
                    <div className="hm-container py-3 d-flex flex-wrap justify-content-between align-items-center" style={{ gap: 12 }}>
                        <div>
                            <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.16em', textTransform: 'uppercase', color: '#64634f' }}>
                                <i className="fas fa-lock mr-1" /> Panel internal
                            </div>
                            <h1 className="hm-display mb-0" style={{ fontSize: 'clamp(20px,2.6vw,28px)', fontWeight: 800, letterSpacing: '-.02em' }}>Produk</h1>
                        </div>
                        <div className="d-flex flex-wrap align-items-center" style={{ gap: 10 }}>
                            <Link href="/admin/orders" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }}><i className="fas fa-box mr-1" /> Pesanan</Link>
                            <Link href="/admin/products" className="hm-btn hm-btn-gold" style={{ padding: '7px 14px', fontSize: 11.5 }}><i className="fas fa-shoe-prints mr-1" /> Produk</Link>
                            <Link href="/sketch/home" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }}>Toko</Link>
                            <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '7px 14px', fontSize: 11.5 }} onClick={logout}><i className="fas fa-right-from-bracket mr-1" /> Keluar</button>
                        </div>
                    </div>
                </header>

                <div className="hm-container" style={{ paddingTop: 24, paddingBottom: 56 }}>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-3" style={{ gap: 10 }}>
                        <form className="d-flex" style={{ gap: 8, maxWidth: 460, width: '100%' }} onSubmit={(e) => { e.preventDefault(); load(1, search); }}>
                            <input className="form-control" placeholder="Cari nama atau slug…" value={search} onChange={(e) => setSearch(e.target.value)} />
                            <button className="hm-btn hm-btn-outline-dark" disabled={loading}>Cari</button>
                        </form>
                        <button type="button" className="hm-btn hm-btn-gold" onClick={() => { setErrors({}); setForm({ ...EMPTY }); }}>
                            <i className="fas fa-plus mr-2" /> Produk baru
                        </button>
                    </div>

                    <Notice>{notice}</Notice>
                    <Notice error>{error}</Notice>

                    {form && (
                        <div className="hm-panel p-4 mb-4">
                            <h2 className="hm-display mb-3" style={{ fontSize: 22 }}>{form.id ? 'Edit produk' : 'Produk baru'}</h2>
                            <form onSubmit={submit}>
                                <div className="row">
                                    <div className="col-md-6">{field('p-name', 'Nama', 'name', { required: true })}</div>
                                    <div className="col-md-6">{field('p-slug', 'Slug', 'slug', { required: true, placeholder: 'contoh: chelsea-boots' })}</div>
                                    <div className="col-md-6">{field('p-price', 'Harga dasar (Rp)', 'base_price', { required: true, type: 'number', min: 0 })}</div>
                                    <div className="col-md-6">{field('p-weight', 'Berat (gram)', 'weight_grams', { type: 'number', min: 0 })}</div>
                                    <div className="col-md-6">{field('p-thumb', 'Path thumbnail', 'thumbnail', { placeholder: '/assets/images/...' })}</div>
                                    <div className="col-md-6">{field('p-glb', 'Path model GLB', 'glb_model_path', { placeholder: '/assets/images/products/...' })}</div>
                                    <div className="col-12">
                                        <div className="form-group mb-2">
                                            <label htmlFor="p-desc" className="mb-1" style={{ fontSize: 11.5, letterSpacing: '.06em', textTransform: 'uppercase', color: '#64634f' }}>Deskripsi</label>
                                            <textarea id="p-desc" className="form-control" rows={3} value={form.description || ''} onChange={(e) => setField('description', e.target.value)} />
                                            {errors.description && <div style={{ fontSize: 11.5, color: '#b7410e', marginTop: 3 }}>{errors.description}</div>}
                                        </div>
                                    </div>
                                </div>
                                <label className="d-flex align-items-center mb-3" style={{ gap: 8 }}>
                                    <input type="checkbox" checked={Boolean(form.published)} onChange={(e) => setField('published', e.target.checked)} /> Tampilkan di katalog publik
                                </label>
                                <div className="d-flex" style={{ gap: 8 }}>
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'form'}>{busy === 'form' ? 'Menyimpan...' : 'Simpan produk'}</button>
                                    <button type="button" className="hm-btn hm-btn-outline-dark" onClick={() => setForm(null)}>Batal</button>
                                </div>
                            </form>
                        </div>
                    )}

                    {loading ? (
                        <div className="text-center py-5" style={{ color: '#64634f' }}><i className="fas fa-circle-notch fa-spin mr-2" /> Memuat produk…</div>
                    ) : (
                        <div className="hm-panel p-0" style={{ overflow: 'hidden' }}>
                            <div className="table-responsive">
                                <table className="table mb-0" style={{ background: '#fffdf9' }}>
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th>Slug</th>
                                            <th>Harga</th>
                                            <th>Berat</th>
                                            <th>Status</th>
                                            <th />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {products.map((product) => (
                                            <tr key={product.id}>
                                                <td>
                                                    <div style={{ fontWeight: 700 }}>{product.name}</div>
                                                    <div className="hm-mono" style={{ fontSize: 10.5, color: '#8a826f' }}>{product.glb_model_path ? 'GLB tersedia' : 'Tanpa GLB (mode foto)'}</div>
                                                </td>
                                                <td><code>{product.slug}</code></td>
                                                <td>{fmtRp(product.base_price)}</td>
                                                <td>{product.weight_grams || 0} g</td>
                                                <td>{product.published ? <span className="badge badge-success">Publik</span> : <span className="badge badge-secondary">Draft</span>}</td>
                                                <td style={{ whiteSpace: 'nowrap', textAlign: 'right' }}>
                                                    <button type="button" className="btn btn-sm btn-outline-secondary mr-1" onClick={() => { setErrors({}); setForm({ ...EMPTY, ...product, description: product.description || '', weight_grams: product.weight_grams || '', thumbnail: product.thumbnail || '', glb_model_path: product.glb_model_path || '' }); }}>Edit</button>
                                                    <button type="button" className="btn btn-sm btn-outline-danger" disabled={busy === `delete-${product.id}`} onClick={() => remove(product)}>Hapus</button>
                                                </td>
                                            </tr>
                                        ))}
                                        {products.length === 0 && <tr><td colSpan={6} className="text-center py-4" style={{ color: '#64634f' }}>Belum ada produk.</td></tr>}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {pagination && pagination.last_page > 1 && (
                        <div className="d-flex flex-wrap justify-content-between align-items-center p-3 mt-3" style={{ background: '#fffdf9', border: '1px solid rgba(46,47,36,.1)', borderRadius: 8, gap: 8 }}>
                            <span className="hm-mono" style={{ fontSize: 11, color: '#64634f' }}>{pagination.from || 0}–{pagination.to || 0} dari {pagination.total} produk</span>
                            <div className="d-flex align-items-center" style={{ gap: 8 }}>
                                <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '6px 12px', fontSize: 11.5 }} disabled={loading || pagination.current_page <= 1} onClick={() => load(pagination.current_page - 1, search)}>Sebelumnya</button>
                                <span style={{ fontSize: 12 }}>Halaman {pagination.current_page} / {pagination.last_page}</span>
                                <button type="button" className="hm-btn hm-btn-outline-dark" style={{ padding: '6px 12px', fontSize: 11.5 }} disabled={loading || pagination.current_page >= pagination.last_page} onClick={() => load(pagination.current_page + 1, search)}>Berikutnya</button>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </SketchLayout>
    );
}
