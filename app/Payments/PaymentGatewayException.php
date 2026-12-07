<?php

/**
 * app/Payments/PaymentGatewayException.php
 * Exception khusus kegagalan pembayaran / gateway.
 */

namespace App\Payments;

use RuntimeException;

/**
 * Dilempar saat operasi gateway pembayaran gagal atau input tidak valid
 * (server key kosong, order sudah dibayar, nominal salah, dst).
 */
class PaymentGatewayException extends RuntimeException
{
}
