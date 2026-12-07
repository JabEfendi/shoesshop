<?php
/**
 * File: tests/Feature/AdminProductTest.php
 * Ringkasan: File ini menguji CRUD produk lewat endpoint admin: proteksi akses customer, daftar & pencarian produk, pembuatan, pembaruan, penghapusan, serta validasi slug unik dan harga.
 */


namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji CRUD produk lewat endpoint admin: proteksi akses customer, daftar & pencarian produk, pembuatan, pembaruan, penghapusan, serta validasi slug unik dan harga.
 */
class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Customer biasa ditolak (403) saat mengakses endpoint admin produk.
     */
    public function test_customer_cannot_access_admin_products(): void
    {
        $this->actingAs($this->user('customer@example.test'))
            ->getJson('/admin/products')
            ->assertForbidden();
    }

    /**
     * Admin dapat menampilkan seluruh produk dan mencari berdasarkan kata kunci.
     */
    public function test_admin_can_list_and_search_products(): void
    {
        $admin = $this->user('admin@example.test', true);
        Product::create(['slug' => 'derby', 'name' => 'Derby', 'base_price' => 845000, 'published' => true]);
        Product::create(['slug' => 'loafers', 'name' => 'Loafers', 'base_price' => 795000, 'published' => false]);

        $this->actingAs($admin)->getJson('/admin/products')
            ->assertOk()
            ->assertJsonCount(2, 'products');

        $this->actingAs($admin)->getJson('/admin/products?q=derby')
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.slug', 'derby');
    }

    /**
     * Admin dapat membuat, memperbarui, lalu menghapus produk melalui endpoint JSON.
     */
    public function test_admin_can_create_update_and_delete_product(): void
    {
        $admin = $this->user('admin2@example.test', true);

        $created = $this->actingAs($admin)->postJson('/admin/products', [
            'slug' => 'new-boots',
            'name' => 'New Boots',
            'description' => 'Sepatu baru.',
            'base_price' => 1000000,
            'weight_grams' => 1200,
            'thumbnail' => '/assets/images/new.webp',
            'glb_model_path' => null,
            'published' => true,
        ])->assertOk()->json('product');

        $this->assertSame('new-boots', $created['slug']);

        $this->actingAs($admin)->putJson("/admin/products/{$created['id']}", [
            'slug' => 'new-boots',
            'name' => 'New Boots Updated',
            'base_price' => 1100000,
            'weight_grams' => 1250,
            'published' => false,
        ])->assertOk();

        $product = Product::find($created['id']);
        $this->assertSame('New Boots Updated', $product->name);
        $this->assertFalse($product->published);

        $this->actingAs($admin)->deleteJson("/admin/products/{$created['id']}")->assertOk();
        $this->assertNull(Product::find($created['id']));
    }

    /**
     * Pembuatan produk menolak slug duplikat dan harga negatif.
     */
    public function test_create_validates_unique_slug_and_price(): void
    {
        $admin = $this->user('admin3@example.test', true);
        Product::create(['slug' => 'derby', 'name' => 'Derby', 'base_price' => 845000]);

        $this->actingAs($admin)->postJson('/admin/products', [
            'slug' => 'derby',
            'name' => 'Duplikat',
            'base_price' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['slug', 'base_price']);
    }

    private function user(string $email, bool $admin = false): User
    {
        $user = User::create(['name' => 'Admin Test', 'email' => $email, 'password' => 'password123']);

        if ($admin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user;
    }
}
