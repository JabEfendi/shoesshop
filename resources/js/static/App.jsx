import { lazy, Suspense, useEffect, useState } from 'react';
import { StaticRouter } from './inertia';
import { ELEMENTS, getModel, getProduct, MODELS, MODEL_ELEMENTS, PRESETS, SIZE_CHART } from './catalog';
import { cartSubtotal, getCart, getOrders } from './store';

const Home = lazy(() => import('../Pages/Sketch/Home'));
const Shop = lazy(() => import('../Pages/Sketch/Shop'));
const ChooseModel = lazy(() => import('../Pages/Sketch/ChooseModel'));
const Customizer = lazy(() => import('../Pages/Sketch/Customizer'));
const CustomizerPreview = lazy(() => import('../Pages/Sketch/CustomizerPreview'));
const ProductDetail = lazy(() => import('../Pages/Sketch/ProductDetail'));
const Sizing = lazy(() => import('../Pages/Sketch/Sizing'));
const Cart = lazy(() => import('../Pages/Sketch/Cart'));
const Checkout = lazy(() => import('../Pages/Sketch/Checkout'));
const OrderDashboard = lazy(() => import('../Pages/Sketch/OrderDashboard'));
const OurStory = lazy(() => import('../Pages/Sketch/OurStory'));
const Login = lazy(() => import('../Pages/Auth/Login'));
const Register = lazy(() => import('../Pages/Auth/Register'));

const expedisi = [
    { id: 'jne-regular', name: 'JNE Reguler', etd: '3-4 hari', price: 18000 },
    { id: 'anteraja-regular', name: 'AnterAja Reguler', etd: '2-3 hari', price: 16000 },
    { id: 'id-express', name: 'ID Express', etd: '1-2 hari', price: 28000 },
];

function PageLoader() {
    return <div className="hm-page-loader">
        <div className="hm-page-loader__brand">
            <span className="hm-page-loader__dot" />
            <span>SHOESHOP.ID</span>
        </div>
    </div>;
}

function NotFound() {
    return <div style={{ minHeight: '100vh', display: 'grid', placeItems: 'center', padding: 24, background: '#f2ebd0', color: '#303018', fontFamily: 'Inter, sans-serif' }}><div><p style={{ letterSpacing: '.12em', fontSize: 12 }}>404</p><h1>Halaman tidak ditemukan.</h1><a href="/sketch/home">Kembali ke home</a></div></div>;
}

function resolvePage(pathname) {
    if (pathname === '/' || pathname === '/sketch' || pathname === '/sketch/' || pathname === '/sketch/home') return ['Sketch/Home', <Home models={MODELS} />];
    if (pathname === '/sketch/shop') return ['Sketch/Shop', <Shop presets={PRESETS} />];
    if (pathname === '/sketch/custom') return ['Sketch/ChooseModel', <ChooseModel models={MODELS} />];
    if (pathname === '/sketch/our-story') return ['Sketch/OurStory', <OurStory />];
    if (pathname === '/sketch/sizing') return ['Sketch/Sizing', <Sizing chart={SIZE_CHART} next_url="/sketch/cart" />];
    if (pathname === '/sketch/cart') {
        const items = getCart();
        return ['Sketch/Cart', <Cart items={items} subtotal={cartSubtotal(items)} />];
    }
    if (pathname === '/sketch/checkout') {
        const subtotal = cartSubtotal();
        return ['Sketch/Checkout', <Checkout expedisi={expedisi} payment_rules={{ dp_pct: 50, methods: { qris: 'QRIS', 'virtual-account': 'Virtual Account' } }} subtotal={subtotal} alamat_default={{ penerima: '', hp: '', alamat: '', kota: '', kode_pos: '', catatan: '' }} />];
    }
    if (pathname === '/sketch/account/orders') return ['Sketch/OrderDashboard', <OrderDashboard orders={getOrders()} />];
    if (pathname === '/login') return ['Auth/Login', <Login />];
    if (pathname === '/register') return ['Auth/Register', <Register />];

    const preview = pathname.match(/^\/sketch\/custom\/([^/]+)\/preview$/);
    if (preview) { const model = getModel(preview[1]); return ['Sketch/CustomizerPreview', <CustomizerPreview model={model} elements={ELEMENTS.filter((element) => MODEL_ELEMENTS[model.slug]?.includes(element.slug))} lead_time="+/- 7 hari kerja" garansi="3 hari (video unboxing wajib)" />]; }
    const customizer = pathname.match(/^\/sketch\/custom\/([^/]+)$/);
    if (customizer) { const model = getModel(customizer[1]); return ['Sketch/Customizer', <Customizer model={model} elements={ELEMENTS.filter((element) => MODEL_ELEMENTS[model.slug]?.includes(element.slug))} />]; }
    const product = pathname.match(/^\/sketch\/shop\/([^/]+)$/);
    if (product) return ['Sketch/ProductDetail', <ProductDetail product={getProduct(product[1])} />];
    return ['NotFound', <NotFound />];
}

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
