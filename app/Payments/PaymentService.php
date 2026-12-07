<?php

/**
 * app/Payments/PaymentService.php
 * Orkestrasi pembayaran order: DP, pelunasan, notifikasi, dan sinkronisasi.
 */

namespace App\Payments;

use App\Enums\ProductionStage;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Support\OrderNotifier;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service pembayaran order yang membungkus gateway aktif.
 * Mengatur nominal DP/pelunasan, verifikasi notifikasi, dan status order.
 */
class PaymentService
{
    /** Gateway aktif disuntikkan lewat container. */
    public function __construct(private readonly PaymentGateway $gateway)
    {
    }

    /** Nama gateway pembayaran aktif. */
    public function gatewayName(): string
    {
        return $this->gateway->name();
    }

    /** Nominal DP dari order (minimal 0). */
    public function dpAmount(Order $order): int
    {
        return max(0, (int) $order->dp_amount);
    }

    /** Sisa pelunasan = total order dikurangi DP (minimal 0). */
    public function settlementAmount(Order $order): int
    {
        return max(0, (int) $order->total - (int) $order->dp_amount);
    }

    /** True bila order masih menunggu pembayaran DP. */
    public function canPayDp(Order $order): bool
    {
        return $order->payment_status === 'pending';
    }

    /** True bila DP sudah dibayar dan pelunasan sudah dibuka. */
    public function canPaySettlement(Order $order): bool
    {
        return $order->payment_status === 'dp_paid' && $this->settlementUnlocked($order);
    }

    /**
     * Pelunasan baru dibuka setelah sepatu siap dikirim, bukan langsung setelah DP.
     */
    public function settlementUnlocked(Order $order): bool
    {
        $stage = $order->production_stage ?? ProductionStage::fromLegacyOrderStatus($order->status);

        return $stage->isAtLeast(ProductionStage::ReadyToShip);
    }

    /** Mulai pembayaran DP untuk order (tolak bila DP sudah dibayar). */
    public function startDp(Order $order): Payment
    {
        $this->ensureNotCancelled($order);

        if (in_array($order->payment_status, ['dp_paid', 'paid'], true)) {
            throw new PaymentGatewayException('DP untuk pesanan ini sudah dibayar.');
        }

        return $this->start($order, Payment::TYPE_DP, $this->dpAmount($order));
    }

    /** Mulai pembayaran pelunasan setelah DP terbayar dan syarat terpenuhi. */
    public function startSettlement(Order $order): Payment
    {
        $this->ensureNotCancelled($order);

        if ($order->payment_status === 'paid') {
            throw new PaymentGatewayException('Pesanan ini sudah lunas.');
        }

        if ($order->payment_status !== 'dp_paid') {
            throw new PaymentGatewayException('Bayar DP terlebih dahulu sebelum pelunasan.');
        }

        if (! $this->settlementUnlocked($order)) {
            throw new PaymentGatewayException('Pelunasan tersedia setelah pesanan siap dikirim.');
        }

        return $this->start($order, Payment::TYPE_SETTLEMENT, $this->settlementAmount($order));
    }

    /** Bungkus pembuatan payment dengan lock per order+tipe. */
    private function start(Order $order, string $type, int $amount): Payment
    {
        // Serialkan pembuatan payment per order+tipe agar double-click tidak
        // menghasilkan dua transaksi pending yang bisa dibayar dua kali.
        $lock = Cache::lock('payment:'.$order->id.':'.$type, 60);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            throw new PaymentGatewayException('Pembayaran sedang diproses. Coba lagi sebentar.');
        }

        try {
            return $this->createPayment($order, $type, $amount);
        } finally {
            $lock->release();
        }
    }

    /** Buat/lanjutkan payment pending lalu panggil gateway untuk charge. */
    private function createPayment(Order $order, string $type, int $amount): Payment
    {
        if ($amount <= 0) {
            throw new PaymentGatewayException('Nominal pembayaran tidak valid.');
        }

        $existing = $order->payments()
            ->where('type', $type)
            ->where('status', Payment::STATUS_PENDING)
            ->latest()
            ->first();

        if ($existing) {
            if ($existing->redirect_url && (! $existing->expires_at || $existing->expires_at->isFuture())) {
                return $existing;
            }

            $existing->update(['status' => Payment::STATUS_EXPIRED]);
        }

        $payment = $order->payments()->create([
            'type' => $type,
            'provider' => $this->gateway->name(),
            'external_id' => $this->externalId($order, $type),
            'status' => Payment::STATUS_PENDING,
            'amount' => $amount,
            'expires_at' => now()->addMinutes((int) config('payment.expiry_minutes', 1440)),
        ]);

        try {
            $charge = $this->gateway->createCharge($payment, $this->customer($order));
        } catch (\Throwable $e) {
            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'note' => Str::limit($e->getMessage(), 200),
            ]);

            Log::warning('Gagal membuat charge pembayaran.', [
                'order' => $order->number,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException('Pembayaran belum bisa dibuat. Coba lagi atau hubungi admin.', 0, $e);
        }

        $payment->update([
            'snap_token' => $charge['token'] ?? null,
            'redirect_url' => $charge['redirect_url'] ?? null,
            'expires_at' => $charge['expires_at'] ?? $payment->expires_at,
            'raw_payload' => $charge['raw'] ?? null,
        ]);

        $order->update([
            'payment_provider' => $this->gateway->name(),
            'payment_expires_at' => $payment->expires_at,
        ]);

        return $payment->refresh();
    }

    /** Verifikasi signature notifikasi Midtrans (dukung rotasi key) lalu proses. */
    public function handleNotification(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $signatureKeys = array_values(array_filter(
            (array) config('payment.midtrans.signature_keys', []),
            fn ($key) => filled($key),
        ));

        // Akun Midtrans lama: Signature Secret Key sama dengan Server Key.
        if ($signatureKeys === []) {
            $legacyKey = (string) config('payment.midtrans.server_key');
            $signatureKeys = filled($legacyKey) ? [$legacyKey] : [];
        }

        if ($orderId === '' || $signature === '' || $signatureKeys === []) {
            throw new PaymentGatewayException('Payload notifikasi Midtrans tidak lengkap.');
        }

        $valid = false;

        // Terima lebih dari satu key agar rotasi Signature Secret Key aman.
        foreach ($signatureKeys as $signatureKey) {
            if (hash_equals(hash('sha512', $orderId.$statusCode.$grossAmount.$signatureKey), $signature)) {
                $valid = true;
                break;
            }
        }

        if (! $valid) {
            throw new PaymentGatewayException('Signature notifikasi Midtrans tidak valid.');
        }

        return $this->processPayload($payload);
    }

    /** Sinkronkan status payment dengan menanyakan provider langsung. */
    public function syncPayment(Payment $payment): array
    {
        return $this->processPayload($this->gateway->status($payment->external_id));
    }

    /** Tandai DP/pelunasan lunas manual oleh admin di dalam transaksi DB. */
    public function markPaidManually(Order $order, string $type, ?int $adminId = null, ?string $note = null): Payment
    {
        $this->ensureNotCancelled($order);

        if (! in_array($type, [Payment::TYPE_DP, Payment::TYPE_SETTLEMENT], true)) {
            throw new PaymentGatewayException('Tipe pembayaran tidak dikenal.');
        }

        $amount = $type === Payment::TYPE_DP ? $this->dpAmount($order) : $this->settlementAmount($order);

        if ($type === Payment::TYPE_DP && in_array($order->payment_status, ['dp_paid', 'paid'], true)) {
            throw new PaymentGatewayException('DP untuk pesanan ini sudah tercatat.');
        }

        if ($type === Payment::TYPE_SETTLEMENT && $order->payment_status === 'paid') {
            throw new PaymentGatewayException('Pesanan ini sudah lunas.');
        }

        return DB::transaction(function () use ($order, $type, $amount, $adminId, $note) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            // Cek ulang di dalam transaksi: order bisa dibatalkan bersamaan.
            $this->ensureNotCancelled($order);

            $payment = $order->payments()
                ->where('type', $type)
                ->where('status', Payment::STATUS_PENDING)
                ->latest()
                ->first();

            $payment ??= $order->payments()->create([
                'type' => $type,
                'provider' => 'manual',
                'external_id' => $this->externalId($order, $type, 'MANUAL'),
                'status' => Payment::STATUS_PENDING,
                'amount' => $amount,
            ]);

            $payment->update([
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
                'verified_by' => $adminId,
                'verified_at' => now(),
                'note' => $note ?: 'Ditandai lunas oleh admin.',
            ]);

            $this->applyPaid($order, $payment);

            return $payment->refresh();
        });
    }

    /** Terapkan status dari payload ke payment & order secara idempoten. */
    private function processPayload(array $payload): array
    {
        $externalId = (string) ($payload['order_id'] ?? '');
        $payment = Payment::query()->where('external_id', $externalId)->first();

        if (! $payment) {
            return ['ok' => true, 'ignored' => true, 'reason' => 'payment_not_found'];
        }

        $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));

        if ($grossAmount !== (int) $payment->amount) {
            $payment->update(['raw_payload' => array_merge($payment->raw_payload ?? [], $payload)]);

            Log::warning('Nominal notifikasi pembayaran tidak cocok.', [
                'external_id' => $externalId,
                'expected' => $payment->amount,
                'received' => $grossAmount,
            ]);

            return ['ok' => true, 'ignored' => true, 'reason' => 'amount_mismatch'];
        }

        $state = $this->mapState($payload);

        return DB::transaction(function () use ($payment, $payload, $state) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if ($order->status === 'cancelled') {
                if ($payment->status !== Payment::STATUS_PAID) {
                    $payment->status = Payment::STATUS_EXPIRED;
                    $payment->note = 'Pesanan sudah dibatalkan.';
                    $payment->save();
                }

                return ['ok' => true, 'ignored' => true, 'reason' => 'order_cancelled'];
            }

            $payment->raw_payload = array_merge($payment->raw_payload ?? [], $payload);

            if ($state === Payment::STATUS_PAID) {
                if ($payment->status !== Payment::STATUS_PAID) {
                    $payment->status = Payment::STATUS_PAID;
                    $payment->paid_at = now();
                    $this->applyPaid($order, $payment);
                }
            } elseif (in_array($state, [Payment::STATUS_EXPIRED, Payment::STATUS_FAILED], true)) {
                if ($payment->status !== Payment::STATUS_PAID) {
                    $payment->status = $state;
                }
            }

            $payment->save();

            return [
                'ok' => true,
                'status' => $payment->status,
                'order_payment_status' => $order->payment_status,
            ];
        });
    }

    /** Perbarui status bayar order lalu kirim notifikasi pelanggan. */
    private function applyPaid(Order $order, Payment $payment): void
    {
        if ($payment->type === Payment::TYPE_DP) {
            $order->payment_status = 'dp_paid';
            $order->dp_paid_at ??= now();

            if ($order->production_stage === null || $order->production_stage === ProductionStage::Queued) {
                $order->production_stage = ProductionStage::Cutting;
                $order->production_stage_updated_at = now();
                $order->status = 'production';
            }
        } else {
            $order->payment_status = 'paid';
            $order->paid_at ??= now();
        }

        $order->save();

        app(OrderNotifier::class)->paymentReceived($order, $payment);
    }

    /** Map transaction_status + fraud_status Midtrans ke status Payment. */
    private function mapState(array $payload): string
    {
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            return $fraudStatus === 'accept' ? Payment::STATUS_PAID : Payment::STATUS_PENDING;
        }

        if ($transactionStatus === 'pending') {
            return Payment::STATUS_PENDING;
        }

        if ($transactionStatus === 'expire') {
            return Payment::STATUS_EXPIRED;
        }

        return Payment::STATUS_FAILED;
    }

    /** Tolak operasi bila order sudah dibatalkan. */
    private function ensureNotCancelled(Order $order): void
    {
        if ($order->status === 'cancelled') {
            throw new PaymentGatewayException('Pesanan ini sudah dibatalkan.');
        }
    }

    /** Susun data customer (nama, telepon, email) dari order untuk gateway. */
    private function customer(Order $order): array
    {
        return [
            'name' => $order->recipient_name,
            'phone' => $order->phone,
            'email' => $order->user?->email,
        ];
    }

    /** Buat external order id unik per order+tipe untuk gateway. */
    private function externalId(Order $order, string $type, ?string $suffix = null): string
    {
        $base = preg_replace('/[^A-Za-z0-9\-]/', '-', $order->number);
        $suffix ??= strtoupper($type === Payment::TYPE_DP ? 'DP' : 'SETTLE');

        return $base.'-'.$suffix.'-'.strtoupper(Str::random(6));
    }
}
