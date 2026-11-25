<?php

namespace App\Payments\Contracts;

use App\Models\Payment;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Buat transaksi pembayaran dan kembalikan data minimal:
     * token, redirect_url, expires_at, raw.
     */
    public function createCharge(Payment $payment, array $customer): array;

    /**
     * Ambil status transaksi langsung dari provider (untuk sandbox/lokal).
     */
    public function status(string $externalId): array;
}
