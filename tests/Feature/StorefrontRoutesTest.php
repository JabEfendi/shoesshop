<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
    }

    public function test_storefront_pages_are_available(): void
    {
        $this->get('/')->assertRedirect('/sketch/home');
        $this->get('/sketch')->assertRedirect('/sketch/home');

        $routes = [
            '/sketch/home',
            '/sketch/shop',
            '/sketch/custom',
            '/sketch/sizing',
            '/sketch/cart',
            '/sketch/our-story',
            '/sketch/terms',
            '/sketch/privacy',
            '/sketch/warranty',
            '/products',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_each_configured_model_has_product_and_customization_pages(): void
    {
        foreach (['boots', 'chelsea', 'pantofel', 'docmart', 'loafers'] as $slug) {
            $this->get("/sketch/shop/{$slug}")->assertOk();
            $this->get("/sketch/custom/{$slug}")->assertOk();
            $this->get("/sketch/custom/{$slug}/preview")->assertOk();
        }
    }

    public function test_legal_pages_expose_their_content(): void
    {
        foreach (['terms', 'privacy', 'warranty'] as $kind) {
            $this->get("/sketch/{$kind}")
                ->assertOk()
                ->assertSee('Sketch\\/Legal', false)
                ->assertSee('&quot;kind&quot;:&quot;'.$kind.'&quot;', false);
        }
    }

    public function test_csrf_token_endpoint_returns_a_token(): void
    {
        $this->getJson('/csrf-token')
            ->assertOk()
            ->assertJsonStructure(['token'])
            ->assertJsonPath('token', fn ($token) => is_string($token) && $token !== '');
    }

    public function test_database_backed_products_are_available(): void
    {
        $this->get('/products/leather-boot')->assertOk();
        $this->get('/products/chelsea-boot')->assertOk();
    }

    public function test_catalog_only_slug_renders_3d_configurator_page(): void
    {
        // Simulasikan slug yang belum ada di tabel products (mis. DB belum di-seed
        // untuk model tersebut). Halaman harus tetap membuka configurator 3D.
        Product::query()->where('slug', 'monkey-boots')->delete();

        $this->get('/products/monkey-boots')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Product/Show')
                ->where('product.slug', 'monkey-boots')
                ->has('category_labels')
                ->has('customization_options'));
    }

    public function test_sketch_product_detail_always_has_sizes(): void
    {
        $this->get('/sketch/shop/boots')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sketch/ProductDetail')
                ->has('product.sizes')
                ->has('product.gallery'));
    }

    public function test_unknown_product_and_model_slugs_return_not_found(): void
    {
        foreach ([
            '/products/unknown-model',
            '/sketch/shop/unknown-model',
            '/sketch/custom/unknown-model',
            '/sketch/custom/unknown-model/preview',
        ] as $route) {
            $this->get($route)->assertNotFound();
        }
    }
}
