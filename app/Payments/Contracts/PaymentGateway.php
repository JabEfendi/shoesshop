<?php

/**
 * app/Payments/Contracts/PaymentGateway.php
 * Kontrak antarmuka gateway pembayaran (buat transaksi dan cek status).
 */

namespace App\Payments\Contracts;

use App\Models\Payment;

/**
 * Kontrak semua gateway pembayaran (demo, Midtrans).
 * Implementasi wajib mengembalikan struktur charge yang seragam agar
 * PaymentService tidak bergantung pada provider tertentu.
 */
interface PaymentGateway
{
    /** Nama gateway, dipakai sebagai nilai kolom payments.provider. */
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
