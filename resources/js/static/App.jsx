/**
 * resources/js/static/App.jsx
 * Root SPA statis: memetakan path URL → komponen halaman (lazy), merender via StaticRouter, dan re-render saat navigasi.
 */
import { lazy, Suspense, useEffect, useState } from 'react';
import { StaticRouter } from './inertia';
import { ELEMENTS, findModel, getConfiguratorData, getProduct, MODELS, MODEL_ELEMENTS, PRESETS, SIZE_CHART } from './catalog';
import { buildTracking, cartSubtotal, getCart, getOrders } from './store';

const Home = lazy(() => import('../Pages/Sketch/Home'));
const HomeV2 = lazy(() => import('../Pages/Sketch/HomeV2'));
const Shop = lazy(() => import('../Pages/Sketch/Shop'));
const ChooseModel = lazy(() => import('../Pages/Sketch/ChooseModel'));
const Customizer = lazy(() => import('../Pages/Sketch/Customizer'));
const CustomizerPreview = lazy(() => import('../Pages/Sketch/CustomizerPreview'));
const ProductDetail = lazy(() => import('../Pages/Sketch/ProductDetail'));
const ProductIndex = lazy(() => import('../Pages/Product/Index'));
const ProductShow = lazy(() => import('../Pages/Product/Show'));
const Sizing = lazy(() => import('../Pages/Sketch/Sizing'));
const Cart = lazy(() => import('../Pages/Sketch/Cart'));
const Checkout = lazy(() => import('../Pages/Sketch/Checkout'));
const OrderDashboard = lazy(() => import('../Pages/Sketch/OrderDashboard'));
const Profile = lazy(() => import('../Pages/Sketch/Profile'));
const OurStory = lazy(() => import('../Pages/Sketch/OurStory'));
const Legal = lazy(() => import('../Pages/Sketch/Legal'));
const Login = lazy(() => import('../Pages/Auth/Login'));
const Register = lazy(() => import('../Pages/Auth/Register'));
const ForgotPassword = lazy(() => import('../Pages/Auth/ForgotPassword'));
const ResetPassword = lazy(() => import('../Pages/Auth/ResetPassword'));
const VerifyEmail = lazy(() => import('../Pages/Auth/VerifyEmail'));
const AdminOrders = lazy(() => import('../Pages/Admin/Orders'));
const AdminProducts = lazy(() => import('../Pages/Admin/Products'));

/** Daftar opsi ekspedisi statis untuk halaman checkout demo. */
const expedisi = [
    { id: 'jne-regular', name: 'JNE Reguler', etd: '3-4 hari', price: 18000 },
    { id: 'anteraja-regular', name: 'AnterAja Reguler', etd: '2-3 hari', price: 16000 },
    { id: 'id-express', name: 'ID Express', etd: '1-2 hari', price: 28000 },
];

// Bentuk data yang diharapkan halaman Product/Index (katalog Laravel).
const catalogProducts = PRESETS.map((product) => ({
    id: product.slug,
    slug: product.slug,
    name: product.name,
    base_price: product.price,
    thumbnail: product.image,
}));

/** Fallback Suspense: layar loader brand saat chunk halaman dimuat. */
function PageLoader() {
    return <div className="hm-page-loader">
        <div className="hm-page-loader__brand">
            <span className="hm-page-loader__dot" />
            <span>SHOESHOP.ID</span>
        </div>
    </div>;
}

/** Halaman 404 sederhana untuk path yang tidak dikenal. */
function NotFound() {
    return <div style={{ minHeight: '100vh', display: 'grid', placeItems: 'center', padding: 24, background: '#f3eee1', color: '#2e2f24', fontFamily: 'Inter, sans-serif' }}><div><p style={{ letterSpacing: '.12em', fontSize: 12 }}>404</p><h1>Halaman tidak ditemukan.</h1><a href="/sketch/home">Kembali ke home</a></div></div>;
}

/**
 * resolvePage — ubah pathname menjadi [nama komponen, elemen halaman]. Menangani route statis,
 * pola dinamis (custom preview, detail produk), dan mengambil data dari catalog/store lokal.
 * @param {string} pathname path URL aktif
 * @returns {[string, JSX.Element]} pasangan nama komponen & elemen
 */
function resolvePage(pathname) {
    if (pathname === '/' || pathname === '/sketch' || pathname === '/sketch/' || pathname === '/sketch/home') return ['Sketch/Home', <Home models={MODELS} />];
    if (pathname === '/sketch/home-v2') return ['Sketch/HomeV2', <HomeV2 models={MODELS} />];
    if (pathname === '/sketch/shop') return ['Sketch/Shop', <Shop presets={PRESETS} />];
    if (pathname === '/products') return ['Product/Index', <ProductIndex products={catalogProducts} />];
    if (pathname === '/sketch/custom') return ['Sketch/ChooseModel', <ChooseModel models={MODELS} />];
    if (pathname === '/sketch/our-story') return ['Sketch/OurStory', <OurStory />];
    if (pathname === '/sketch/terms') return ['Sketch/Legal', <Legal kind="terms" />];
    if (pathname === '/sketch/privacy') return ['Sketch/Legal', <Legal kind="privacy" />];
    if (pathname === '/sketch/warranty') return ['Sketch/Legal', <Legal kind="warranty" />];
    if (pathname === '/sketch/sizing') return ['Sketch/Sizing', <Sizing chart={SIZE_CHART} next_url="/sketch/cart" />];
    if (pathname === '/sketch/cart') {
        const items = getCart();
        return ['Sketch/Cart', <Cart items={items} subtotal={cartSubtotal(items)} />];
    }
    if (pathname === '/sketch/checkout' || pathname === '/checkout') {
        const subtotal = cartSubtotal();
        return ['Sketch/Checkout', <Checkout expedisi={expedisi} payment_rules={{ dp_pct: 50, methods: { qris: 'QRIS', 'virtual-account': 'Virtual Account' } }} subtotal={subtotal} alamat_default={{ penerima: '', hp: '', alamat: '', kota: '', kode_pos: '', catatan: '' }} />];
    }
    if (pathname === '/sketch/account/orders') {
        const orders = getOrders().map((order) => ({ ...order, tracking: order.tracking || buildTracking(order) }));
        return ['Sketch/OrderDashboard', <OrderDashboard orders={orders} tracking_meta={{ provider: 'manual', auto_sync: false }} />];
    }
    if (pathname === '/sketch/account/profile') return ['Sketch/Profile', <Profile />];
    if (pathname === '/login') return ['Auth/Login', <Login />];
    if (pathname === '/register') return ['Auth/Register', <Register />];
    if (pathname === '/forgot-password') return ['Auth/ForgotPassword', <ForgotPassword />];
    if (/^\/reset-password\/[^/]+$/.test(pathname)) return ['Auth/ResetPassword', <ResetPassword />];
    if (pathname === '/email/verify') return ['Auth/VerifyEmail', <VerifyEmail />];
    if (pathname === '/admin/orders') return ['Admin/Orders', <AdminOrders />];
    if (pathname === '/admin/products') return ['Admin/Products', <AdminProducts />];

    const preview = pathname.match(/^\/sketch\/custom\/([^/]+)\/preview$/);
    if (preview) { const model = findModel(preview[1]); if (!model) return ['NotFound', <NotFound />]; return ['Sketch/CustomizerPreview', <CustomizerPreview model={model} elements={ELEMENTS.filter((element) => MODEL_ELEMENTS[model.slug]?.includes(element.slug))} lead_time="+/- 7 hari kerja" garansi="3 hari (video unboxing wajib)" />]; }
    const customizer = pathname.match(/^\/sketch\/custom\/([^/]+)$/);
    if (customizer) { const model = findModel(customizer[1]); if (!model) return ['NotFound', <NotFound />]; return ['Sketch/Customizer', <Customizer model={model} elements={ELEMENTS.filter((element) => MODEL_ELEMENTS[model.slug]?.includes(element.slug))} />]; }
    const product = pathname.match(/^\/sketch\/shop\/([^/]+)$/);
    if (product) { const item = getProduct(product[1]); return item ? ['Sketch/ProductDetail', <ProductDetail product={item} />] : ['NotFound', <NotFound />]; }
    const catalogProduct = pathname.match(/^\/products\/([^/]+)$/);
    if (catalogProduct) {
        const config = getConfiguratorData(catalogProduct[1]);
        return config
            ? ['Product/Show', <ProductShow product={config.product} category_labels={config.category_labels} customization_options={config.customization_options} />]
            : ['NotFound', <NotFound />];
    }
    return ['NotFound', <NotFound />];
}

/**
 * App — komponen akar SPA. Menyimpan lokasi aktif, berlangganan popstate & event
 * `shoesshop:change` untuk re-render, lalu merender halaman hasil resolvePage di dalam StaticRouter.
 */
export default function App() {
    const [, refresh] = useState(0);
    const [location, setLocation] = useState(() => window.location.pathname);
    useEffect(() => {
        const update = () => { refresh((value) => value + 1); setLocation(window.location.pathname); };
        window.addEventListener('popstate', update);
        window.addEventListener('shoesshop:change', update);
        return () => { window.removeEventListener('popstate', update); window.removeEventListener('shoesshop:change', update); };
    }, []);
    const [component, page] = resolvePage(location);
    return <StaticRouter component={component}><Suspense fallback={<PageLoader />}>{page}</Suspense></StaticRouter>;
}
