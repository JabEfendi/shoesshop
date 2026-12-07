/** resources/js/Pages/Sketch/Shop.jsx
 * Halaman koleksi preset: grid produk dengan filter kategori, urutan harga, dan pemilih varian warna.
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import ColorSwatches, { resolveVariants } from '../../Components/Sketch/ColorSwatches';
import { useQueryState } from '../../lib/useQueryState';

const CATEGORIES = [
// Kategori filter yang tersedia di toolbar koleksi.
    ['all', 'Semua'],
    ['casual', 'Casual'],
    ['formal', 'Formal'],
];

/** Kartu produk koleksi dengan pemilih varian warna.
 * 
 * @param {{product: Object}} props
 * @returns {JSX.Element}
 */
function ProductCard({ product }) {
    const variants = resolveVariants(product);
    const [variant, setVariant] = useState(0);

    return (
        <article className="hm-product-card">
            <Link href={`/sketch/shop/${product.slug}`} className="hm-card-img" aria-label={product.name}>
                <img
                    src={product.image}
                    alt={product.name}
                    loading="lazy"
                    style={variants[variant]?.filter ? { filter: variants[variant].filter } : undefined}
                />
            </Link>
            <div className="hm-card-body">
                <h3 className="hm-product-name">
                    <Link href={`/sketch/shop/${product.slug}`}>{product.name}</Link>
                </h3>
                <p className="hm-product-price">{fmt(product.price)}</p>
                {variants.length > 1 && (
                    <div style={{ marginTop: 12 }}>
                        <ColorSwatches variants={variants} value={variant} onChange={setVariant} />
                    </div>
                )}
            </div>
        </article>
    );
}

/** Halaman koleksi preset dengan filter kategori & urutan harga.
 * 
 * @param {{presets?: Array}} props
 * @returns {JSX.Element}
 */
export default function Shop({ presets = [] }) {
    const [category, setCategory] = useQueryState('kategori', 'all');
    const [sort, setSort] = useQueryState('urut', 'collection');
    const visible = presets
        .filter((p) => category === 'all' || p.type === category)
        .sort((a, b) => (sort === 'low' ? a.price - b.price : sort === 'high' ? b.price - a.price : 0));

    return (
        <SketchLayout title="Koleksi | SHOESHOP.ID" active="Shop">
            <section id="koleksi" className="hm-section">
                <div className="hm-section-inner">
                    <div className="hm-shop-head">
                        <p className="hm-kicker">Semua siluet</p>
                        <h2 className="hm-heading" style={{ fontSize: 'clamp(30px, 4vw, 52px)', marginBottom: 8 }}>
                            Pilih pasanganmu
                        </h2>
                        <p className="hm-body-text" style={{ maxWidth: 520, marginBottom: 40 }}>
                            Filter berdasarkan gaya atau urutkan sesuai harga. Klik kartu untuk detail,
                            atau buka studio kustom untuk merancang sendiri.
                        </p>
                    </div>

                    <div className="hm-shop-toolbar">
                        <div className="hm-filter-tabs" role="group" aria-label="Kategori">
                            {CATEGORIES.map(([value, label]) => (
                                <button
                                    key={value}
                                    type="button"
                                    aria-pressed={category === value}
                                    className={`hm-filter-tab${category === value ? ' is-active' : ''}`}
                                    onClick={() => setCategory(value)}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                        <label className="hm-sort">
                            <span>Urutkan</span>
                            <select value={sort} onChange={(e) => setSort(e.target.value)}>
                                <option value="collection">Koleksi</option>
                                <option value="low">Harga terendah</option>
                                <option value="high">Harga tertinggi</option>
                            </select>
                        </label>
                    </div>

                    {visible.length === 0 ? (
                        <div className="hm-empty">
                            <h3 className="hm-heading" style={{ fontSize: 28 }}>Belum ada produk di kategori ini.</h3>
                            <p className="hm-body-text">Coba pilih kategori lain atau lihat seluruh koleksi.</p>
                            <button type="button" className="hm-btn hm-btn-outline-dark" onClick={() => setCategory('all')}>
                                Lihat semua
                            </button>
                        </div>
                    ) : (
                        <div className="hm-product-grid">
                            {visible.map((p) => <ProductCard key={p.slug} product={p} />)}
                        </div>
                    )}
                </div>
            </section>
        </SketchLayout>
    );
}
