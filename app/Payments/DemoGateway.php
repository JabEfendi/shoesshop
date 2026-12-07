<?php

/**
 * app/Payments/DemoGateway.php
 * Gateway pembayaran mode demo tanpa API, untuk presentasi.
 */

namespace App\Payments;

use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Support\DemoMode;
use Illuminate\Support\Str;

/**
 * Gateway presentasi. Tidak memanggil API mana pun dan hanya boleh aktif
 * lewat PAYMENT_GATEWAY=demo + PAYMENT_DEMO_ENABLED=true.
 */
class DemoGateway implements PaymentGateway
{
    /** Nama gateway demo, selalu 'demo'. */
    public function name(): string
    {
        return 'demo';
    }

    /**
     * Buat charge demo tanpa memanggil API: hanya membuat token dan URL
     * halaman pembayaran demo. Wajib aktif lewat DemoMode.
     */
    public function createCharge(Payment $payment, array $customer): array
    {
        if (! DemoMode::enabled()) {
            throw new PaymentGatewayException('Mode demo pembayaran tidak aktif.');
        }

        return [
            'token' => 'demo-'.Str::random(24),
            'redirect_url' => route('demo.payments.show', $payment),
            'expires_at' => now()->addMinutes((int) config('payment.expiry_minutes', 1440)),
            'raw' => [
                'demo' => true,
                'order_id' => $payment->external_id,
                'amount' => $payment->amount,
            ],
        ];
    }

    /**
     * Kembalikan status transaksi demo dari data Payment lokal dengan format
     * yang mirip respons Midtrans.
     */
    public function status(string $externalId): array
    {
        $payment = Payment::query()->where('external_id', $externalId)->first();

        if (! $payment) {
            throw new PaymentGatewayException('Pembayaran demo tidak ditemukan.');
        }

        $transactionStatus = match ($payment->status) {
            Payment::STATUS_PAID => 'settlement',
            Payment::STATUS_EXPIRED => 'expire',
            Payment::STATUS_FAILED => 'failure',
            default => 'pending',
        };

        return [
            'order_id' => $externalId,
            'status_code' => $payment->status === Payment::STATUS_PAID ? '200' : '201',
            'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'transaction_status' => $transactionStatus,
            'fraud_status' => 'accept',
        ];
    }
}
