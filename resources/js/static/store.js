import { ELEMENTS, getModel, MODEL_ELEMENTS } from './catalog';

const CART_KEY = 'shoesshop-static-cart';
const ORDER_KEY = 'shoesshop-static-orders';
const notify = () => window.dispatchEvent(new Event('shoesshop:change'));

const read = (key) => {
    try { return JSON.parse(localStorage.getItem(key) || '[]'); } catch { return []; }
};

const write = (key, value) => {
    localStorage.setItem(key, JSON.stringify(value));
    notify();
};

export const getCart = () => read(CART_KEY);
export const cartSubtotal = (items = getCart()) => items.reduce((total, item) => total + item.unit_total * item.qty, 0);
export const updateCart = (id, qty) => write(CART_KEY, getCart().map((item) => item.id === id ? { ...item, qty: Math.max(1, Math.min(10, qty)) } : item));
export const removeCart = (id) => write(CART_KEY, getCart().filter((item) => item.id !== id));

export const addCartItem = ({ type, model_slug, size, selection = {}, fit = {}, foot_photo = null }) => {
    const model = getModel(model_slug);
    const choices = type === 'custom'
        ? ELEMENTS.filter((element) => MODEL_ELEMENTS[model.slug]?.includes(element.slug)).map((element) => element.defaults[selection[element.slug] ?? 0]).filter(Boolean)
        : [];
    const add_ons = choices.reduce((total, choice) => total + (choice.p || 0), 0);
    const designSignature = type === 'custom'
        ? `${model.slug}|${Object.keys(selection).sort().map((key) => `${key}:${selection[key]}`).join('|')}`
        : `preset|${model.slug}`;
    const item = {
        id: `${type}-${model.slug}-${size}-${designSignature}`,
        design_signature: type === 'custom' ? designSignature : null,
        type,
        model_slug: model.slug,
        name: model.name,
        size,
        qty: 1,
        base_price: model.price,
        add_ons,
        unit_total: model.price + add_ons,
        configuration: selection,
        fit,
        foot_photo: foot_photo ? { name: foot_photo.name, type: foot_photo.type, size: foot_photo.size } : null,
        variant_summary: type === 'custom' ? choices.map((choice) => choice.n).join(' - ') : `Classic ${model.name}`,
    };
    write(CART_KEY, [...getCart(), item]);
    return item;
};

export const getOrders = () => read(ORDER_KEY);

/* Tahap produksi internal — mirror dari app/Enums/ProductionStage.php */
export const PRODUCTION_STAGES = [
    { key: 'queued', label: 'Pesanan dibuat', description: 'Pesanan tercatat dan menunggu pembayaran DP.' },
    { key: 'cutting', label: 'Pola & potong kulit', description: 'Kulit dipilih, dipola, dan dipotong sesuai ukuran.' },
    { key: 'stitching', label: 'Jahit upper', description: 'Panel upper dijahit dan dibentuk.' },
    { key: 'soling', label: 'Pemasangan sol', description: 'Upper disatukan dengan sol dan welt.' },
    { key: 'qc', label: 'Quality control', description: 'Pemeriksaan jahitan, sol, dan finishing.' },
    { key: 'ready_to_ship', label: 'Siap kirim', description: 'Pesanan lolos QC dan disiapkan untuk pengiriman.' },
    { key: 'shipped', label: 'Dikirim', description: 'Paket diserahkan ke kurir.' },
    { key: 'delivered', label: 'Diterima', description: 'Paket diterima penerima.' },
];

export const buildTracking = (order) => {
    const stage = order?.production_stage || 'queued';
    const currentIndex = Math.max(0, PRODUCTION_STAGES.findIndex((step) => step.key === stage));

    return {
        stage,
        stage_label: PRODUCTION_STAGES[currentIndex]?.label || 'Pesanan dibuat',
        stage_updated_at: order?.production_stage_updated_at || null,
        steps: PRODUCTION_STAGES.map((step, index) => ({
            ...step,
            status: index < currentIndex ? 'done' : index === currentIndex ? 'active' : 'pending',
        })),
        shipment: order?.shipment || null,
    };
};

export const createOrder = (data = {}) => {
    const items = getCart();
    if (items.length === 0) return null;
    const subtotal = cartSubtotal(items);
    const shipping = Number(data.shipping_price) || 18000;
    const total = subtotal + shipping;
    const now = new Date();
    const order = {
        id: `INV-${now.getTime()}`,
        tgl: now.toLocaleDateString('id-ID'),
        status: 'awaiting_payment',
        production_stage: 'queued',
        production_stage_updated_at: now.toISOString(),
        payment_status: 'pending',
        shipping_method: data.shipping_method || 'JNE Reguler',
        payment_method: data.payment_method || 'qris',
        items: items.map((item) => ({ n: item.name, size: item.size, qty: item.qty, price: item.unit_total })),
        tagihan: { total, dp: Math.ceil(total / 2), pelunasan_sisa: Math.floor(total / 2), lunas: false },
    };
    order.tracking = buildTracking(order);
    write(ORDER_KEY, [order, ...getOrders()]);
    write(CART_KEY, []);
    return order;
};
