<?php
/**
 * File: tests/Feature/DemoFlowTest.php
 * Ringkasan: File ini menguji mode pembayaran demo: checkout via gateway demo, simulasi DP dan pelunasan, tampilan instrumen QRIS/virtual account, proteksi akses, dan simulasi pemajuan order produksi hingga terkirim.
 */


namespace Tests\Feature;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji mode pembayaran demo: checkout via gateway demo, simulasi DP dan pelunasan, tampilan instrumen QRIS/virtual account, proteksi akses, dan simulasi pemajuan order produksi hingga terkirim.
 */
class DemoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
        config()->set('payment.default', 'demo');
        config()->set('payment.demo_enabled', true);
    }

    /**
     * Checkout memakai gateway demo dan mengarahkan ke halaman pembayaran demo.
     */
    public function test_checkout_uses_demo_gateway_and_redirects_to_demo_page(): void
    {
        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');

        $user = $this->makeUser();

        $response = $this->actingAs($user)->post('/checkout', $this->checkoutPayload());

        $order = Order::query()->sole();
        $payment = $order->payments()->sole();

        $response->assertRedirect(route('demo.payments.show', $payment));
        $this->assertSame('demo', $order->payment_provider);
        $this->assertSame('demo', $payment->provider);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
    }

    /**
     * Customer menyimulasikan pembayaran DP lalu pelunasan setelah order siap kirim.
     */
    public function test_customer_can_simulate_dp_and_settlement_payment(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/payments/dp")
            ->assertOk()
            ->assertJsonPath('payment.type', Payment::TYPE_DP);

        $dp = $order->payments()->where('type', Payment::TYPE_DP)->sole();

        $this->actingAs($order->user)
            ->get("/demo/payments/{$dp->id}")
            ->assertOk()
            ->assertSee('Mode demo presentasi');

        $this->actingAs($order->user)
            ->post("/demo/payments/{$dp->id}/pay")
            ->assertRedirect(route('demo.payments.show', $dp));

        $order->refresh();
        $this->assertSame('dp_paid', $order->payment_status);
        $this->assertSame(Payment::STATUS_PAID, $dp->refresh()->status);

        // Pelunasan baru dibuka setelah pesanan siap dikirim.
        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/payments/settlement")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pelunasan tersedia setelah pesanan siap dikirim.');

        foreach ([ProductionStage::Stitching, ProductionStage::Soling, ProductionStage::QualityControl, ProductionStage::ReadyToShip] as $stage) {
            $this->actingAs($order->user)
                ->postJson("/demo/orders/{$order->id}/advance")
                ->assertOk();
        }

        $this->assertSame(ProductionStage::ReadyToShip, $order->refresh()->production_stage);

        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/payments/settlement")
            ->assertOk()
            ->assertJsonPath('payment.type', Payment::TYPE_SETTLEMENT);

        $settlement = $order->payments()->where('type', Payment::TYPE_SETTLEMENT)->sole();

        $this->actingAs($order->user)
            ->post("/demo/payments/{$settlement->id}/pay")
            ->assertRedirect(route('demo.payments.show', $settlement));

        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    /**
     * Halaman demo menampilkan instrumen QRIS beserta NMID dan tombol simulasi.
     */
    public function test_demo_page_shows_qris_instrument(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($order->user)->postJson("/orders/{$order->id}/payments/dp")->assertOk();
        $payment = $order->payments()->where('type', Payment::TYPE_DP)->sole();

        $this->actingAs($order->user)
            ->get("/demo/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('Pindai QRIS')
            ->assertSee('NMID')
            ->assertSee('Simulasikan pembayaran berhasil');
    }

    /**
     * Halaman demo menampilkan nomor virtual account untuk metode pembayaran VA.
     */
    public function test_demo_page_shows_virtual_account_numbers(): void
    {
        $order = $this->makeOrder(['payment_method' => 'virtual-account']);
        $this->actingAs($order->user)->postJson("/orders/{$order->id}/payments/dp")->assertOk();
        $payment = $order->payments()->where('type', Payment::TYPE_DP)->sole();

        $this->actingAs($order->user)
            ->get("/demo/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('Nomor Virtual Account')
            ->assertSee('BCA Virtual Account')
            ->assertSee('8808');
    }

    /**
     * Respons JSON checkout menyertakan payment_url menuju halaman demo.
     */
    public function test_checkout_json_response_redirects_to_demo_payment(): void
    {
        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');

        $response = $this->actingAs($this->makeUser())
            ->postJson('/checkout', $this->checkoutPayload())
            ->assertOk()
            ->assertJsonPath('ok', true);

        $order = Order::query()->sole();
        $payment = $order->payments()->sole();

        $this->assertSame(route('demo.payments.show', $payment), $response->json('payment_url'));
    }

    /**
     * Customer lain tidak boleh membuka halaman pembayaran demo milik pengguna lain.
     */
    public function test_other_customer_cannot_open_demo_payment(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($order->user)->postJson("/orders/{$order->id}/payments/dp")->assertOk();
        $payment = $order->payments()->where('type', Payment::TYPE_DP)->sole();

        $this->actingAs($this->makeUser())
            ->get("/demo/payments/{$payment->id}")
            ->assertForbidden();
    }

    /**
     * Halaman demo tidak tersedia (404) saat mode demo dimatikan.
     */
    public function test_demo_payment_is_not_available_when_disabled(): void
    {
        config()->set('payment.default', 'midtrans');
        config()->set('payment.demo_enabled', false);

        $order = $this->makeOrder();
        $payment = $this->makePayment($order, Payment::TYPE_DP, 500000);

        $this->actingAs($order->user)
            ->get("/demo/payments/{$payment->id}")
            ->assertNotFound();
    }

    /**
     * Mode demo tetap diblokir di environment production meskipun flag aktif.
     */
    public function test_demo_payment_is_blocked_in_production_even_when_flag_is_on(): void
    {
        $this->assertTrue(\App\Support\DemoMode::enabled());

        $this->app['env'] = 'production';

        $order = $this->makeOrder();
        $payment = $this->makePayment($order, Payment::TYPE_DP, 500000);

        $this->actingAs($order->user)
            ->get("/demo/payments/{$payment->id}")
            ->assertNotFound();

        $this->assertFalse(\App\Support\DemoMode::enabled());
    }

    /**
     * Mode demo memajukan order dari produksi hingga terkirim dan berstatus selesai.
     */
    public function test_demo_can_advance_order_from_production_to_delivered(): void
    {
        $order = $this->makeOrder(['payment_status' => 'dp_paid', 'dp_paid_at' => now(), 'production_stage' => ProductionStage::Cutting]);

        $this->actingAs($order->user)
            ->postJson("/demo/orders/{$order->id}/advance")
            ->assertOk();

        $this->assertSame(ProductionStage::Stitching, $order->refresh()->production_stage);

        foreach ([ProductionStage::Soling, ProductionStage::QualityControl, ProductionStage::ReadyToShip] as $stage) {
            $this->actingAs($order->user)
                ->postJson("/demo/orders/{$order->id}/advance")
                ->assertOk();
        }

        $this->assertSame(ProductionStage::ReadyToShip, $order->refresh()->production_stage);

        $this->actingAs($order->user)
            ->postJson("/demo/orders/{$order->id}/advance")
            ->assertOk();

        $order->refresh();
        $this->assertSame(ProductionStage::Shipped, $order->production_stage);
        $this->assertNotNull($order->shipment);
        $this->assertNotNull($order->shipment->tracking_number);

        foreach ([ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered] as $status) {
            $this->actingAs($order->user)
                ->postJson("/demo/orders/{$order->id}/advance")
                ->assertOk();

            $order->refresh();
            $this->assertSame($status, $order->shipment->status);
        }

        $this->assertSame(ProductionStage::Delivered, $order->refresh()->production_stage);
        $this->assertSame('completed', $order->status);
    }

    /**
     * Order tidak bisa dimajukan sebelum pembayaran DP diterima.
     */
    public function test_demo_cannot_advance_before_dp_is_paid(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($order->user)
            ->postJson("/demo/orders/{$order->id}/advance")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pembayaran DP belum diterima.');
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Customer Demo',
            'email' => 'demo'.uniqid().'@example.test',
            'password' => 'password123',
        ]);
    }

    private function checkoutPayload(): array
    {
        return [
            'recipient_name' => 'Customer Demo',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-regular',
            'payment_method' => 'qris',
            'tos' => true,
        ];
    }

    private function makeOrder(array $overrides = []): Order
    {
        $user = $this->makeUser();

        return Order::create(array_merge([
            'number' => 'INV-DEMO-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1000000,
            'total' => 1018000,
            'dp_amount' => 509000,
            'recipient_name' => 'Customer Demo',
            'phone' => '081234567890',
            'address' => 'Jl. Test',
            'city' => 'Depok',
            'postal_code' => '16411',
        ], $overrides));
    }

    private function makePayment(Order $order, string $type, int $amount): Payment
    {
        return $order->payments()->create([
            'type' => $type,
            'provider' => 'demo',
            'external_id' => $order->number.'-'.strtoupper($type).'-DEMO',
            'status' => Payment::STATUS_PENDING,
            'amount' => $amount,
        ]);
    }
}
