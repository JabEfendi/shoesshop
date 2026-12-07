<?php
/**
 * File: tests/Feature/SeoRoutesTest.php
 * Ringkasan: File ini menguji route SEO: robots.txt menunjuk ke sitemap dan sitemap.xml memuat URL storefront serta produk.
 */


namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji route SEO: robots.
 */
class SeoRoutesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * robots.txt menunjuk ke sitemap.xml dan melarang perayapan /admin.
     */
    public function test_robots_txt_points_to_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('Sitemap: '.url('/sitemap.xml'));
        $response->assertSee('Disallow: /admin');
    }

    /**
     * sitemap.xml memuat URL halaman sketch dan produk.
     */
    public function test_sitemap_lists_sketch_and_product_urls(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee(url('/sketch/home'));
        $response->assertSee(url('/sketch/shop/boots'));
        $response->assertSee(url('/sketch/terms'));
    }
}
