<?php
/**
 * File: tests/Feature/CheckoutFlowTest.php
 * Ringkasan: File ini menguji alur checkout menyeluruh: menambah sepatu custom ke cart, membuat order, autentikasi wajib, batas order aktif, registrasi customer, dan validasi item cart.
 */


namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji alur checkout menyeluruh: menambah sepatu custom ke cart, membuat order, autentikasi wajib, batas order aktif, registrasi customer, dan validasi item cart.
 */
class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
    }

    /**
     * Alur penuh: tambah sepatu custom ke cart, checkout, dan order tersimpan dengan subtotal, ongkir, total, dan DP yang benar.
     */
    public function test_customer_can_add_custom_shoe_to_cart_and_create_order(): void
    {
        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');

        $this->get('/sketch/cart')->assertOk()->assertSee('Custom Boots 6');

        $user = User::create(['name' => 'Rafie Test', 'email' => 'rafie@example.test', 'password' => 'password123']);

        $this->actingAs($user)->post('/checkout', [
            'recipient_name' => 'Rafie Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-regular',
            'payment_method' => 'qris',
            'tos' => true,
        ])->assertRedirect('/sketch/account/orders');

        $order = Order::query()->sole()->first();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(1425000, $order->subtotal);
        $this->assertSame(18000, $order->shipping_price);
        $this->assertSame(1443000, $order->total);
        $this->assertSame(721500, $order->dp_amount);
        $this->assertCount(1, $order->items);
        $this->assertSame('boots', $order->items->first()->model_slug);
        $this->assertSame([], $this->app['session']->get('cart.items', []));
    }

    /**
     * Halaman checkout dan dashboard order mewajibkan login.
     */
    public function test_checkout_requires_authentication_and_order_dashboard_is_private(): void
    {
        $this->get('/sketch/checkout')->assertRedirect('/login');
        $this->get('/sketch/account/orders')->assertRedirect('/login');
    }

    /**
     * Checkout menolak jika batas pesanan aktif per user sudah tercapai.
     */
    public function test_checkout_respects_active_order_limit(): void
    {
        config()->set('shop.max_active_orders_per_user', 1);
        config()->set('shop.daily_production_capacity', 100);

        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');

        $user = User::create(['name' => 'Limit Test', 'email' => 'limit@example.test', 'password' => 'password123']);

        Order::create([
            'number' => 'INV-LIMIT-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1000000,
            'total' => 1018000,
            'dp_amount' => 509000,
            'recipient_name' => 'Limit Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test',
            'city' => 'Depok',
            'postal_code' => '16411',
        ]);

        $this->actingAs($user)->postJson('/checkout', [
            'recipient_name' => 'Limit Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-regular',
            'payment_method' => 'qris',
            'tos' => true,
        ])->assertUnprocessable()->assertJsonPath('errors.checkout.0', fn ($message) => str_contains($message, 'pesanan aktif'));
    }

    /**
     * Registrasi membuat akun, login, lalu dashboard order privat dapat diakses.
     */
    public function test_customer_can_register_and_access_private_order_dashboard(): void
    {
        $this->post('/register', [
            'name' => 'Customer Baru',
            'email' => 'customer@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', ['email' => 'customer@example.test']);

        // Registrasi tidak lagi auto-login (anti account enumeration), jadi
        // customer masuk lewat halaman login setelah akun dibuat.
        $this->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'password123',
        ])->assertRedirect('/sketch/account/orders');

        $this->get('/sketch/account/orders')->assertOk();
    }

    /**
     * Cart menolak model tidak dikenal (404) dan nilai kustomisasi tidak valid (422).
     */
    public function test_cart_rejects_unknown_models_and_invalid_customization_values(): void
    {
        $this->post('/cart', ['type' => 'preset', 'model_slug' => 'unknown', 'size' => 42])->assertNotFound();

        $this->post('/cart', [
            'type' => 'custom', 'model_slug' => 'boots', 'size' => 42, 'selection' => ['kulit' => 99],
        ])->assertStatus(422);
    }

    /**
     * Endpoint JSON untuk SPA statis mencakup status auth, operasi cart, dan data checkout.
     */
    public function test_static_spa_json_endpoints_expose_cart_checkout_and_auth(): void
    {
        $this->getJson('/auth/user')->assertOk()->assertJson(['user' => null]);

        $itemId = $this->postJson('/cart', [
            'type' => 'preset', 'model_slug' => 'boots', 'size' => 42,
        ])->assertOk()->assertJsonPath('items.0.model_slug', 'boots')->json('items.0.id');

        $this->getJson('/sketch/cart')->assertOk()->assertJsonPath('subtotal', 1250000);

        $this->patchJson('/cart/'.$itemId, ['qty' => 2])->assertOk()->assertJsonPath('subtotal', 2500000);
        $this->deleteJson('/cart/'.$itemId)->assertOk()->assertJsonCount(0, 'items');

        $user = User::create(['name' => 'Rafie JSON', 'email' => 'json@example.test', 'password' => 'password123']);

        $this->actingAs($user)->getJson('/auth/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'json@example.test');

        $this->postJson('/cart', ['type' => 'preset', 'model_slug' => 'derby', 'size' => 41])->assertOk();

        $this->actingAs($user)->getJson('/checkout')
            ->assertOk()
            ->assertJsonPath('subtotal', 845000)
            ->assertJsonPath('alamat_default.penerima', 'Rafie JSON')
            ->assertJsonStructure(['expedisi', 'payment_rules', 'alamat_default']);
    }
}
