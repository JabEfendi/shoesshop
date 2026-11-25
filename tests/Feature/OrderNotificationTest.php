<?php

namespace Tests\Feature;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_queues_order_created_email(): void
    {
        Mail::fake();

        $user = User::create(['name' => 'Notif Test', 'email' => 'notif@example.test', 'password' => 'password123']);

        $order = $this->makeOrder($user);

        app(\App\Support\OrderNotifier::class)->orderCreated($order);

        Mail::assertQueued(OrderMail::class, fn (OrderMail $mail) => $mail->order->id === $order->id
            && $mail->subjectLine === "Pesanan {$order->number} diterima — SHOESHOP.ID");
    }

    public function test_paid_webhook_queues_payment_email_and_sends_whatsapp_when_configured(): void
    {
        Mail::fake();
        Http::fake();
        config()->set('payment.midtrans.server_key', 'test-server-key');
        config()->set('services.fonnte.token', 'fonnte-token');

        $user = User::create(['name' => 'Notif Test', 'email' => 'notif2@example.test', 'password' => 'password123']);
        $order = $this->makeOrder($user);
        $payment = $order->payments()->create([
            'type' => Payment::TYPE_DP,
            'provider' => 'midtrans',
            'external_id' => $order->number.'-DP-NOTIF',
            'status' => Payment::STATUS_PENDING,
            'amount' => 500000,
        ]);

        $statusCode = '200';
        $grossAmount = '500000.00';
        $signature = hash('sha512', $payment->external_id.$statusCode.$grossAmount.'test-server-key');

        $this->postJson('/payments/midtrans/notification', [
            'order_id' => $payment->external_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ])->assertOk();

        Mail::assertQueued(OrderMail::class, fn (OrderMail $mail) => str_contains($mail->subjectLine, 'DP pesanan'));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.fonnte.com/send'
            && $request['target'] === '6281234567890');
    }

    private function makeOrder(User $user): Order
    {
        return Order::create([
            'number' => 'INV-NOTIF-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 0,
            'subtotal' => 1000000,
            'total' => 1000000,
            'dp_amount' => 500000,
            'recipient_name' => $user->name,
            'phone' => '081234567890',
            'address' => 'Jl. Test',
            'city' => 'Depok',
            'postal_code' => '16411',
        ]);
    }
}
