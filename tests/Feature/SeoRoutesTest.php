<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_points_to_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('Sitemap: '.url('/sitemap.xml'));
        $response->assertSee('Disallow: /admin');
    }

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
