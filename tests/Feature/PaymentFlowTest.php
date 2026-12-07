<?php
/**
 * File: tests/Feature/PaymentFlowTest.php
 * Ringkasan: File ini menguji alur pembayaran Midtrans: pembuatan pembayaran DP dan redirect ke Snap, webhook valid, penolakan signature salah, signature secret key, pelunasan, dan penandaan manual oleh admin.
 */


namespace Tests\Feature;

use App\Enums\ProductionStage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * File ini menguji alur pembayaran Midtrans: pembuatan pembayaran DP dan redirect ke Snap, webhook valid, penolakan signature salah, signature secret key, pelunasan, dan penandaan manual oleh admin.
 */
class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
        config()->set('payment.midtrans.server_key', 'test-server-key');
    }

    /**
     * Checkout membuat pembayaran DP Midtrans dan mengarahkan pengguna ke halaman Snap.
     */
    public function test_checkout_creates_dp_payment_and_redirects_to_snap(): void
    {
        Http::fake([
            '*snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc',
            ], 201),
        ]);

        $this->post('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1, 'outsole' => 2],
        ])->assertRedirect('/sketch/cart');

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
        ])->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/abc');

        $order = Order::query()->sole();
        $payment = $order->payments()->sole();

        $this->assertSame(Payment::TYPE_DP, $payment->type);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame(721500, $payment->amount);
        $this->assertSame('midtrans', $order->payment_provider);
        $this->assertNotNull($payment->redirect_url);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/snap/v1/transactions')
            && $request['transaction_details']['gross_amount'] === 721500);
    }

    /**
     * Webhook valid menandai DP lunas, memulai produksi, dan idempoten saat dikirim ulang.
     */
    public function test_valid_webhook_marks_dp_paid_and_starts_production(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makePayment($order, Payment::TYPE_DP, 500000);

        $this->postJson('/payments/midtrans/notification', $this->notification($payment, 'settlement'))
            ->assertOk()
            ->assertJsonPath('status', Payment::STATUS_PAID);

        $payment->refresh();
        $order->refresh();

        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('dp_paid', $order->payment_status);
        $this->assertNotNull($order->dp_paid_at);
        $this->assertSame(ProductionStage::Cutting, $order->production_stage);
        $this->assertSame('production', $order->status);

        // Webhook diulang tidak boleh menggandakan perubahan.
        $this->postJson('/payments/midtrans/notification', $this->notification($payment, 'settlement'))->assertOk();
        $this->assertSame(1, $order->payments()->count());
    }

    /**
     * Webhook dengan signature tidak valid ditolak dan status pembayaran tetap pending.
     */
    public function test_webhook_rejects_invalid_signature(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makePayment($order, Payment::TYPE_DP, 500000);
        $payload = $this->notification($payment, 'settlement');
        $payload['signature_key'] = 'invalid';

        $this->postJson('/payments/midtrans/notification', $payload)->assertForbidden();

        $this->assertSame(Payment::STATUS_PENDING, $payment->refresh()->status);
        $this->assertSame('pending', $order->refresh()->payment_status);
    }

    /**
     * Webhook memakai signature secret key khusus bila dikonfigurasi.
     */
    public function test_webhook_uses_signature_secret_key_when_configured(): void
    {
        config()->set('payment.midtrans.signature_keys', ['signature-secret']);

        $order = $this->makeOrder();
        $payment = $this->makePayment($order, Payment::TYPE_DP, 500000);
        $payload = $this->notification($payment, 'settlement');
        $payload['signature_key'] = hash(
            'sha512',
            $payment->external_id.'200'.number_format((float) $payment->amount, 2, '.', '').'signature-secret'
        );

        $this->postJson('/payments/midtrans/notification', $payload)->assertOk();

        $this->assertSame('dp_paid', $order->refresh()->payment_status);
    }

    /**
     * Webhook pelunasan menandai order sebagai lunas penuh.
     */
    public function test_settlement_webhook_marks_order_paid(): void
    {
        $order = $this->makeOrder(['payment_status' => 'dp_paid', 'dp_paid_at' => now(), 'production_stage' => ProductionStage::Cutting]);
        $payment = $this->makePayment($order, Payment::TYPE_SETTLEMENT, 500000);

        $this->postJson('/payments/midtrans/notification', $this->notification($payment, 'settlement'))->assertOk();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    /**
     * Customer tidak bisa membayar pelunasan sebelum DP terbayar.
     */
    public function test_customer_cannot_pay_settlement_before_dp(): void
    {
        $order = $this->makeOrder();
        $this->makePayment($order, Payment::TYPE_DP, 500000);

        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/payments/settlement")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Bayar DP terlebih dahulu sebelum pelunasan.');
    }

    /**
     * Admin dapat menandai DP lunas secara manual dengan pencatat verifikator.
     */
    public function test_admin_can_mark_dp_paid_manually(): void
    {
        $order = $this->makeOrder();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->postJson("/admin/orders/{$order->id}/payments/mark-paid", ['type' => Payment::TYPE_DP, 'note' => 'Transfer BCA'])
            ->assertOk();

        $this->assertSame('dp_paid', $order->refresh()->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'type' => Payment::TYPE_DP,
            'status' => Payment::STATUS_PAID,
            'verified_by' => $admin->id,
        ]);
    }

    private function makeOrder(array $overrides = []): Order
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer'.uniqid().'@example.test',
            'password' => 'password123',
        ]);

        return Order::create(array_merge([
            'number' => 'INV-TEST-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 0,
            'subtotal' => 1000000,
            'total' => 1000000,
            'dp_amount' => 500000,
            'recipient_name' => 'Customer',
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
            'provider' => 'midtrans',
            'external_id' => $order->number.'-'.strtoupper($type).'-TEST',
            'status' => Payment::STATUS_PENDING,
            'amount' => $amount,
        ]);
    }

    private function notification(Payment $payment, string $transactionStatus): array
    {
        $statusCode = $transactionStatus === 'settlement' ? '200' : '201';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');

        return [
            'order_id' => $payment->external_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $payment->external_id.$statusCode.$grossAmount.'test-server-key'),
        ];
    }
}
