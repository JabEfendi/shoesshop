<?php
/**
 * File: tests/Feature/ShippingRateTest.php
 * Ringkasan: File ini menguji perhitungan ongkos kirim: fallback tarif flat tanpa API key Biteship, pemetaan tarif Biteship, validasi ulang harga saat checkout, dan penolakan tarif dinamis tidak dikenal.
 */


namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * File ini menguji perhitungan ongkos kirim: fallback tarif flat tanpa API key Biteship, pemetaan tarif Biteship, validasi ulang harga saat checkout, dan penolakan tarif dinamis tidak dikenal.
 */
class ShippingRateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
    }

    /**
     * Endpoint tarif memakai tarif flat bila API key Biteship tidak tersedia.
     */
    public function test_rates_endpoint_falls_back_to_flat_rates_without_biteship_key(): void
    {
        $user = $this->makeUser();
        $this->addCartItem();

        $this->actingAs($user)
            ->postJson('/checkout/shipping-rates', ['postal_code' => '16411'])
            ->assertOk()
            ->assertJsonPath('source', 'fallback')
            ->assertJsonCount(5, 'rates')
            ->assertJsonPath('rates.0.id', 'jne-regular');
    }

    /**
     * Endpoint tarif memetakan respons harga Biteship ke format internal.
     */
    public function test_rates_endpoint_maps_biteship_pricing(): void
    {
        config()->set('shipping.providers.biteship.api_key', 'biteship-test-key');
        Http::fake([
            'api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [[
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service_code' => 'REG',
                    'courier_service_name' => 'Reguler',
                    'duration' => '2 - 3 days',
                    'price' => 22000,
                ]],
            ]),
        ]);

        $user = $this->makeUser();
        $this->addCartItem();

        $this->actingAs($user)
            ->postJson('/checkout/shipping-rates', ['postal_code' => '16411'])
            ->assertOk()
            ->assertJsonPath('source', 'biteship')
            ->assertJsonPath('rates.0.id', 'jne-reg')
            ->assertJsonPath('rates.0.price', 22000)
            ->assertJsonPath('rates.0.etd', '2 - 3 hari');

        Http::assertSent(fn ($request) => $request['destination_postal_code'] === 16411);
    }

    /**
     * Checkout memvalidasi ulang harga ongkir dinamis sebelum order dibuat.
     */
    public function test_checkout_revalidates_dynamic_shipping_price(): void
    {
        config()->set('shipping.providers.biteship.api_key', 'biteship-test-key');
        Http::fake([
            'api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [[
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service_code' => 'REG',
                    'courier_service_name' => 'Reguler',
                    'duration' => '2 - 3 days',
                    'price' => 22000,
                ]],
            ]),
        ]);

        $user = $this->makeUser();
        $this->addCartItem();

        $this->actingAs($user)->post('/checkout', [
            'recipient_name' => 'Rafie Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-reg',
            'payment_method' => 'qris',
            'tos' => true,
        ])->assertRedirect('/sketch/account/orders');

        $order = Order::query()->sole();

        $this->assertSame(22000, $order->shipping_price);
        $this->assertSame('jne', $order->shipping_courier);
        $this->assertSame('REG', $order->shipping_service);
    }

    /**
     * Checkout menolak tarif dinamis yang tidak dikenal.
     */
    public function test_checkout_rejects_unknown_dynamic_rate(): void
    {
        $user = $this->makeUser();
        $this->addCartItem();

        $this->actingAs($user)->post('/checkout', [
            'recipient_name' => 'Rafie Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-reg',
            'payment_method' => 'qris',
            'tos' => true,
        ])->assertSessionHasErrors('shipping_method');

        $this->assertDatabaseCount('orders', 0);
    }

    private function makeUser(): User
    {
        return User::create(['name' => 'Rafie Test', 'email' => 'rafie'.uniqid().'@example.test', 'password' => 'password123']);
    }

    private function addCartItem(): void
    {
        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');
    }
}
