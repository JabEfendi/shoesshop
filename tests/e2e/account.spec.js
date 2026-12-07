/**
 * tests/e2e/account.spec.js
 * Test E2E Playwright: registrasi, update profil, simpan alamat, dan prefill alamat saat checkout.
 */
import { expect, test } from '@playwright/test';

/** Membuat email unik per-run agar tidak bentrok dengan data test sebelumnya. */
const uniqueEmail = (prefix) => `e2e-${prefix}-${Date.now()}-${Math.random().toString(16).slice(2, 8)}@example.test`;

/** Helper: buka /register, isi form, submit, lalu tunggu sampai masuk halaman order. */
async function register(page, email) {
    await page.goto('/register');
    await page.locator('#register-name').fill('E2E Customer');
    await page.locator('#register-email').fill(email);
    await page.locator('#register-password').fill('password123');
    await page.locator('#register-password_confirmation').fill('password123');
    await page.getByRole('button', { name: /Buat akun/ }).click();
    await page.waitForURL('**/sketch/account/orders');
}

/** Skenario: customer baru bisa registrasi, ubah profil, lalu menambah alamat utama. */
test('customer can register, update profile, and save an address', async ({ page }) => {
    const email = uniqueEmail('akun');

    await register(page, email);

    await page.goto('/sketch/account/profile');
    await expect(page.locator('#profile-name')).toHaveValue('E2E Customer');
    await expect(page.locator('#profile-email')).toHaveValue(email);

    await page.locator('#profile-name').fill('E2E Updated');
    await page.locator('#profile-phone').fill('081234567890');
    await page.getByRole('button', { name: 'Simpan profil' }).click();
    await expect(page.getByText('Profil berhasil diperbarui.')).toBeVisible();

    await page.getByRole('button', { name: 'Tambah alamat' }).click();
    await page.locator('#address-recipient').fill('Penerima E2E');
    await page.locator('#address-phone').fill('081234567890');
    await page.locator('#address-city').fill('Depok');
    await page.locator('#address-postal').fill('16411');
    await page.locator('#address-full').fill('Jl. E2E No. 1');
    await page.getByRole('button', { name: 'Simpan alamat' }).click();

    await expect(page.getByText('Alamat berhasil disimpan.')).toBeVisible();
    await expect(page.getByText('Jl. E2E No. 1')).toBeVisible();
    await expect(page.getByText('Utama')).toBeVisible();
});

/** Skenario: alamat yang disimpan di profil otomatis terisi (prefill) saat mulai checkout. */
test('checkout prefills saved address', async ({ page }) => {
    const email = uniqueEmail('alamat');
    await register(page, email);

    await page.goto('/sketch/account/profile');
    await page.getByRole('button', { name: 'Tambah alamat' }).click();
    await page.locator('#address-recipient').fill('Penerima Checkout');
    await page.locator('#address-phone').fill('081298765432');
    await page.locator('#address-city').fill('Bandung');
    await page.locator('#address-postal').fill('40111');
    await page.locator('#address-full').fill('Jl. Prefill No. 7');
    await page.getByRole('button', { name: 'Simpan alamat' }).click();
    await expect(page.getByText('Alamat berhasil disimpan.')).toBeVisible();

    await page.goto('/sketch/shop/boots');
    await page.getByRole('button', { name: '42', exact: true }).click();
    await page.getByRole('button', { name: /Tambah ke Keranjang/ }).click();
    await page.waitForURL('**/sketch/cart');
    await page.getByRole('link', { name: /Checkout/ }).click();
    await page.waitForURL('**/sketch/checkout');

    await expect(page.getByLabel('Nama penerima')).toHaveValue('Penerima Checkout');
    await expect(page.getByLabel('Kota atau kabupaten')).toHaveValue('Bandung');
});
