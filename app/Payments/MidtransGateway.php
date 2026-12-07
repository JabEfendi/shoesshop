<?php

/**
 * app/Payments/MidtransGateway.php
 * Gateway pembayaran Midtrans (Snap) untuk transaksi DP dan pelunasan.
 */

namespace App\Payments;

use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use Illuminate\Support\Facades\Http;

/**
 * Implementasi PaymentGateway untuk Midtrans Snap.
 * createCharge membuat transaksi Snap, status menanyakan status langsung ke API.
 */
class MidtransGateway implements PaymentGateway
{
    /** Nama gateway, selalu 'midtrans'. */
    public function name(): string
    {
        return 'midtrans';
    }

    /**
     * Buat transaksi Midtrans Snap dan kembalikan token, redirect_url,
     * expires_at, dan raw payload. Melempar PaymentGatewayException bila
     * server key kosong atau respons HTTP gagal / tidak berisi redirect_url.
     */
    public function createCharge(Payment $payment, array $customer): array
    {
        $serverKey = (string) config('payment.midtrans.server_key');

        if ($serverKey === '') {
            throw new PaymentGatewayException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->external_id,
                'gross_amount' => $payment->amount,
            ],
            'customer_details' => array_filter([
                'first_name' => $customer['name'] ?? null,
                'email' => $customer['email'] ?? null,
                'phone' => $customer['phone'] ?? null,
            ], fn ($value) => filled($value)),
            'enabled_payments' => config('payment.midtrans.enabled_payments', []),
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('payment.expiry_minutes', 1440),
            ],
            'callbacks' => collect(config('payment.midtrans.callbacks', []))
                ->map(fn ($path) => str_starts_with((string) $path, 'http') ? $path : url($path))
                ->all(),
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post(rtrim((string) config('payment.midtrans.snap_base_url'), '/').'/transactions', $payload);

        if (! $response->successful()) {
            throw new PaymentGatewayException('Gagal membuat transaksi Midtrans (HTTP '.$response->status().').');
        }

        $data = $response->json();

        if (empty($data['redirect_url'])) {
            throw new PaymentGatewayException('Respons Midtrans tidak berisi redirect_url.');
        }

        return [
            'token' => $data['token'] ?? null,
            'redirect_url' => $data['redirect_url'],
            'expires_at' => now()->addMinutes((int) config('payment.expiry_minutes', 1440)),
            'raw' => $data,
        ];
    }

    /**
     * Ambil status transaksi langsung dari API Midtrans berdasarkan order id
     * eksternal, untuk sinkronisasi manual/sandbox.
     */
    public function status(string $externalId): array
    {
        $serverKey = (string) config('payment.midtrans.server_key');

        if ($serverKey === '') {
            throw new PaymentGatewayException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(20)
            ->get(rtrim((string) config('payment.midtrans.api_base_url'), '/').'/'.$externalId.'/status');

        if (! $response->successful()) {
            throw new PaymentGatewayException('Gagal mengambil status Midtrans (HTTP '.$response->status().').');
        }

        return $response->json();
    }
}
