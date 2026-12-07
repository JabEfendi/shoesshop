<?php

/**
 * app/Providers/PaymentServiceProvider.php
 *
 * Provider layanan yang mengikat kontrak PaymentGateway ke implementasi
 * gateway (Demo atau Midtrans) sesuai konfigurasi payment.default.
 */

namespace App\Providers;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\DemoGateway;
use App\Payments\MidtransGateway;
use Illuminate\Support\ServiceProvider;

/**
 * Mengatur binding gateway pembayaran ke dalam container aplikasi.
 */
class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Mengikat interface PaymentGateway ke gateway demo atau Midtrans
     * berdasarkan nilai konfigurasi payment.default.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            return config('payment.default') === 'demo'
                ? new DemoGateway()
                : new MidtransGateway();
        });
    }
}
