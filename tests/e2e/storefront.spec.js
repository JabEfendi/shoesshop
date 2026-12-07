/**
 * tests/e2e/storefront.spec.js
 * Test E2E Playwright (smoke): memastikan halaman storefront, halaman legal, dan endpoint SEO tampil.
 */
import { expect, test } from '@playwright/test';

/** Skenario: halaman utama, shop, dan detail produk storefront dirender dengan konten kunci. */
test('storefront pages render', async ({ page }) => {
    await page.goto('/sketch/home');
    await expect(page).toHaveTitle(/SHOESHOP/i);
    await expect(page.locator('body')).toContainText('SHOESHOP');

    await page.goto('/sketch/shop');
    await expect(page.locator('body')).toContainText('Boots 6"');
    await expect(page.locator('a[href="/sketch/shop/boots"]').first()).toBeVisible();

    await page.goto('/sketch/shop/boots');
    await expect(page.getByRole('button', { name: 'Tambah ke Keranjang' })).toBeVisible();
});

/** Skenario: halaman legal (terms/privacy/warranty) dan endpoint robots.txt + sitemap.xml tersedia. */
test('legal pages and seo endpoints are available', async ({ page, request }) => {
    await page.goto('/sketch/terms');
    await expect(page.locator('body')).toContainText('Syarat');

    await page.goto('/sketch/privacy');
    await expect(page.locator('body')).toContainText('Privasi');

    await page.goto('/sketch/warranty');
    await expect(page.locator('body')).toContainText('Garansi');

    const robots = await request.get('/robots.txt');
    expect(robots.ok()).toBeTruthy();
    expect(await robots.text()).toContain('Sitemap:');

    const sitemap = await request.get('/sitemap.xml');
    expect(sitemap.ok()).toBeTruthy();
    expect(await sitemap.text()).toContain('/sketch/shop/boots');
});
