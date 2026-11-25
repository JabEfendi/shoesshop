const PAYMENT_STATUS = {
    pending: 'Menunggu pembayaran',
    dp_paid: 'DP dibayar',
    paid: 'Lunas',
    failed: 'Gagal',
    expired: 'Kedaluwarsa',
    refunded: 'Dana dikembalikan',
};

const PAYMENT_TYPE = {
    dp: 'DP',
    settlement: 'Pelunasan',
};

const ORDER_STATUS = {
    awaiting_payment: 'Menunggu pembayaran',
    production: 'Produksi',
    shipped: 'Dikirim',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
};

export const paymentStatusLabel = (status) => PAYMENT_STATUS[status] || status || '-';
export const paymentTypeLabel = (type) => PAYMENT_TYPE[type] || type || '-';
export const orderStatusLabel = (status) => ORDER_STATUS[status] || status || '-';
