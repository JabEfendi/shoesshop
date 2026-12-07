/** resources/js/Pages/Sketch/ProductDetail.jsx
 * Halaman detail produk preset: galeri foto, pilih warna & ukuran, lalu tambah ke keranjang atau masuk ke studio custom.
 */
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import SketchLayout, { fmt } from '../../Components/Sketch/SketchLayout';
import ColorSwatches, { resolveVariants } from '../../Components/Sketch/ColorSwatches';

/** Halaman detail produk preset dengan galeri, varian, dan ukuran.
 * 
 * @param {{product: Object}} props
 * @returns {JSX.Element}
 */
export default function ProductDetail({ product }) {
    const sizes = Array.isArray(product.sizes) && product.sizes.length ? product.sizes : [39, 40, 41, 42, 43, 44, 45];
    const leadTime = product.lead_time || '+/- 7 hari';
    const image = product.image || product.thumbnail || null;
    const gallery = (Array.isArray(product.gallery) && product.gallery.length ? product.gallery : [image]).filter(Boolean);
    const description = product.desc || product.description || 'Sepatu kulit handmade dengan konstruksi rapi dan bahan full grain leather.';
    const price = product.price ?? product.base_price ?? 0;
    const variants = resolveVariants(product);
    const [size, setSize] = useState(sizes.includes(42) ? 42 : sizes[0]);
    const [activeImage, setImage] = useState(gallery[0] || null);
    const [variant, setVariant] = useState(0);
    const [processing, setProcessing] = useState(false);

    const addPreset = () => {
    // addPreset(): tambah produk preset (slug + ukuran) ke keranjang, jaga anti double-submit.
        if (processing) return;
        setProcessing(true);
        router.post('/cart', { type: 'preset', model_slug: product.slug, size }, { onFinish: () => setProcessing(false) });
    };

    return (
        <SketchLayout title={`${product.name} | SHOESHOP.ID`} active="Shop">
            <section className="hm-section" style={{ paddingTop: 32 }}>
                <div className="hm-section-inner">
                    <nav className="hm-breadcrumb" aria-label="Breadcrumb">
                        <Link href="/sketch/shop">Koleksi</Link>
                        <span aria-hidden="true">/</span>
                        <span>{product.name}</span>
                    </nav>

                    <div className="hm-pdp">
                        <div className="hm-pdp-gallery">
                            <div className="hm-pdp-main">
                                <img
                                    key={activeImage}
                                    src={activeImage}
                                    alt={product.name}
                                    style={variants[variant]?.filter ? { filter: variants[variant].filter } : undefined}
                                />
                            </div>
                            {gallery.length > 1 && (
                                <div className="hm-pdp-thumbs">
                                    {gallery.map((g, i) => (
                                        <button
                                            key={g}
                                            type="button"
                                            className={`hm-pdp-thumb${activeImage === g ? ' is-active' : ''}`}
                                            aria-label={`Lihat ${product.name}, foto ${i + 1}`}
                                            aria-pressed={activeImage === g}
                                            onClick={() => setImage(g)}
                                        >
                                            <img src={g} alt="" loading="lazy" />
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="hm-pdp-info">
                            <p className="hm-kicker">Preset Edition</p>
                            <h1 className="hm-heading" style={{ fontSize: 'clamp(40px, 5vw, 64px)', marginBottom: 12 }}>
                                {product.name}
                            </h1>
                            <p className="hm-pdp-price">{fmt(price)}</p>
                            <p className="hm-body-text" style={{ marginBottom: 24 }}>
                                {description}. Dipotong dan dijahit dari kulit full grain, siap dipakai
                                untuk tahun-tahun berikutnya.
                            </p>

                            <div className="hm-pdp-block">
                                <p className="hm-kicker" style={{ marginBottom: 10 }}>Warna</p>
                                <ColorSwatches variants={variants} value={variant} onChange={setVariant} large showLabel />
                            </div>

                            <div className="hm-pdp-block">
                                <p className="hm-kicker" style={{ marginBottom: 10 }}>Ukuran (EU)</p>
                                <div className="hm-size-grid">
                                    {sizes.map((sz) => (
                                        <button
                                            key={sz}
                                            type="button"
                                            aria-pressed={sz === size}
                                            className={`hm-size-btn${sz === size ? ' is-active' : ''}`}
                                            onClick={() => setSize(sz)}
                                        >
                                            {sz}
                                        </button>
                                    ))}
                                </div>
                                <Link href="/sketch/sizing" className="hm-text-link">
                                    Panduan ukuran <span aria-hidden="true">&rarr;</span>
                                </Link>
                            </div>

                            <div className="hm-pdp-actions">
                                <button
                                    type="button"
                                    disabled={processing}
                                    aria-busy={processing}
                                    onClick={addPreset}
                                    className="hm-btn hm-btn-navy"
                                    style={{ flex: 1 }}
                                >
                                    {processing ? 'Menambahkan...' : 'Tambah ke Keranjang'}
                                </button>
                                <Link href={`/sketch/custom/${product.slug}`} className="hm-btn hm-btn-outline-dark" style={{ flex: 1 }}>
                                    Custom
                                </Link>
                            </div>

                            <div className="hm-pdp-notes">
                                <p>Estimasi pengerjaan: {leadTime}</p>
                                <p>DP 50% di awal, pelunasan setelah sepatu jadi.</p>
                                <p>Garansi 3 hari dengan video unboxing.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </SketchLayout>
    );
}
