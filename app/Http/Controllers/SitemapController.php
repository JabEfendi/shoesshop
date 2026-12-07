<?php

/**
 * app/Http/Controllers/SitemapController.php
 *
 * Menghasilkan sitemap.xml dan robots.txt secara dinamis dari halaman statis,
 * katalog sketch, serta produk yang dipublikasikan.
 */

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\SketchCatalog;
use Illuminate\Http\Response;

/**
 * Menyajikan file sitemap dan robots untuk mesin pencari.
 */
class SitemapController extends Controller
{
    /**
     * Menghasilkan sitemap.xml dari URL halaman statis, model sketch, dan produk terbit.
     *
     * @return Response Respons XML sitemap.
     */
    public function sitemap(): Response
    {
        $urls = [
            '/',
            '/sketch/home',
            '/sketch/shop',
            '/sketch/custom',
            '/sketch/our-story',
            '/sketch/sizing',
            '/sketch/terms',
            '/sketch/privacy',
            '/sketch/warranty',
            '/products',
        ];

        foreach (array_keys(SketchCatalog::models()) as $slug) {
            $urls[] = '/sketch/shop/'.$slug;
        }

        Product::query()
            ->where('published', true)
            ->pluck('slug')
            ->each(fn (string $slug) => $urls[] = '/products/'.$slug);

        $urls = array_values(array_unique($urls));

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    /**
     * Menghasilkan robots.txt yang mengizinkan perayapan umum namun
     * menutup area admin, checkout, akun, pesanan, dan demo.
     *
     * @return Response Respons teks robots.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /checkout',
            'Disallow: /sketch/account',
            'Disallow: /orders/',
            'Disallow: /demo/',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }
}
