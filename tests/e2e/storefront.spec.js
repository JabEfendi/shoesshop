import { expect, test } from '@playwright/test';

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
