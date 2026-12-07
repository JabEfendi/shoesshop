<?php
/**
 * File: tests/Feature/OrderCancelTest.php
 * Ringkasan: File ini menguji pembatalan order: customer membatalkan order belum dibayar, tidak dapat membatalkan setelah DP, customer lain ditolak, dan pembayaran terhenti setelah dibatalkan.
 */


namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji pembatalan order: customer membatalkan order belum dibayar, tidak dapat membatalkan setelah DP, customer lain ditolak, dan pembayaran terhenti setelah dibatalkan.
 */
class OrderCancelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Customer dapat membatalkan order belum dibayar dan pembayaran DP menjadi expired.
     */
    public function test_customer_can_cancel_unpaid_order(): void
    {
        $order = $this->makeOrder();
        $payment = $this->makePayment($order);

        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(Payment::STATUS_EXPIRED, $payment->refresh()->status);
    }

    /**
     * Order yang sudah membayar DP tidak dapat dibatalkan customer.
     */
    public function test_customer_cannot_cancel_after_dp_paid(): void
    {
        $order = $this->makeOrder(['payment_status' => 'dp_paid', 'status' => 'production']);

        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        $this->assertSame('production', $order->refresh()->status);
    }

    /**
     * Customer lain tidak boleh membatalkan order milik pengguna lain.
     */
    public function test_other_customer_cannot_cancel_order(): void
    {
        $order = $this->makeOrder();
        $other = $this->makeUser('other');

        $this->actingAs($other)
            ->postJson("/orders/{$order->id}/cancel")
            ->assertForbidden();
    }

    /**
     * Pembayaran tidak bisa dimulai setelah order dibatalkan.
     */
    public function test_payment_cannot_start_after_cancellation(): void
    {
        $order = $this->makeOrder(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->makePayment($order);

        $this->actingAs($order->user)
            ->postJson("/orders/{$order->id}/payments/dp")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pesanan ini sudah dibatalkan.');
    }

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix.uniqid().'@example.test',
            'password' => 'password123',
        ]);
    }

    private function makeOrder(array $overrides = []): Order
    {
        $user = $this->makeUser('cancel');

        return Order::create(array_merge([
            'number' => 'INV-CANCEL-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1000000,
            'total' => 1018000,
            'dp_amount' => 509000,
            'recipient_name' => 'Customer Cancel',
            'phone' => '081234567890',
            'address' => 'Jl. Cancel No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
        ], $overrides));
    }

    private function makePayment(Order $order): Payment
    {
        return $order->payments()->create([
            'type' => Payment::TYPE_DP,
            'provider' => 'manual',
            'external_id' => $order->number.'-DP-TEST',
            'status' => Payment::STATUS_PENDING,
            'amount' => (int) $order->dp_amount,
        ]);
    }
}
