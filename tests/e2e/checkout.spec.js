/**
 * tests/e2e/checkout.spec.js
 * Test E2E Playwright: alur checkout lengkap dari tambah-ke-keranjang sampai bayar demo & dashboard order.
 */
import { expect, test } from '@playwright/test';

/** Membuat email unik per-run agar tidak bentrok dengan data test sebelumnya. */
const uniqueEmail = (prefix) => `e2e-${prefix}-${Date.now()}-${Math.random().toString(16).slice(2, 8)}@example.test`;

/** Helper: buka /register, isi form, submit, lalu tunggu sampai masuk halaman order. */
async function register(page, email) {
    await page.goto('/register');
    await page.locator('#register-name').fill('E2E Checkout');
    await page.locator('#register-email').fill(email);
    await page.locator('#register-password').fill('password123');
    await page.locator('#register-password_confirmation').fill('password123');
    await page.getByRole('button', { name: /Buat akun/ }).click();
    await page.waitForURL('**/sketch/account/orders');
}

/** Skenario: checkout produk dengan pembayaran demo (DP) sampai order tampil di dashboard. */
test('customer can checkout with demo payment', async ({ page }) => {
    const email = uniqueEmail('checkout');
    await register(page, email);

    await page.goto('/sketch/shop/boots');
    await page.getByRole('button', { name: '42', exact: true }).click();
    await page.getByRole('button', { name: /Tambah ke Keranjang/ }).click();
    await page.waitForURL('**/sketch/cart');

    await page.getByRole('link', { name: /Checkout/ }).click();
    await page.waitForURL('**/sketch/checkout');
    await expect(page.getByLabel('Nama penerima')).not.toHaveValue('');

    await page.getByLabel('Nomor HP atau WhatsApp').fill('081234567890');
    await page.getByLabel('Alamat lengkap').fill('Jl. Checkout E2E No. 10');
    await page.getByLabel('Kota atau kabupaten').fill('Jakarta Selatan');
    await page.getByLabel('Kode pos').fill('12140');
    await expect(page.getByText(/Estimasi/).first()).toBeVisible();

    await page.getByRole('button', { name: /qris|bank/i }).first().click();
    await page.locator('#tos').check();
    await page.getByRole('button', { name: /Buat Pesanan/ }).click();

    await page.waitForURL('**/demo/payments/**');
    await expect(page.getByText('Mode demo presentasi')).toBeVisible();
    await page.getByRole('button', { name: 'Simulasikan pembayaran berhasil' }).click();

    await expect(page.getByText('DP berhasil diterima')).toBeVisible();
    await page.getByRole('link', { name: 'Buka dashboard order' }).click();
    await page.waitForURL('**/sketch/account/orders');
    await expect(page.getByText(/#INV\//).first()).toBeVisible();
});
