/**
 * resources/js/lib/labels.js
 * Peta label berbahasa Indonesia untuk status pembayaran, tipe pembayaran, dan status pesanan.
 */
/** Label status pembayaran (pending, dp_paid, paid, dst). */
const PAYMENT_STATUS = {
    pending: 'Menunggu pembayaran',
    dp_paid: 'DP dibayar',
    paid: 'Lunas',
    failed: 'Gagal',
    expired: 'Kedaluwarsa',
    refunded: 'Dana dikembalikan',
};

/** Label tipe pembayaran (dp / settlement). */
const PAYMENT_TYPE = {
    dp: 'DP',
    settlement: 'Pelunasan',
};

/** Label status pesanan (awaiting_payment, production, shipped, dst). */
const ORDER_STATUS = {
    awaiting_payment: 'Menunggu pembayaran',
    production: 'Produksi',
    shipped: 'Dikirim',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
};

/**
 * Terjemahkan status pembayaran ke label; fallback ke nilai mentah atau '-'.
 * @param {string} status
 * @returns {string}
 */
export const paymentStatusLabel = (status) => PAYMENT_STATUS[status] || status || '-';
/** Terjemahkan tipe pembayaran ke label. */
export const paymentTypeLabel = (type) => PAYMENT_TYPE[type] || type || '-';
/** Terjemahkan status pesanan ke label. */
export const orderStatusLabel = (status) => ORDER_STATUS[status] || status || '-';
