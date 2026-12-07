<?php

/**
 * app/Support/OrderNotifier.php
 * Pusat notifikasi pesanan: mengirim email (antrean) dan WhatsApp lewat
 * Fonnte untuk perubahan status pesanan, pembayaran, produksi, dan kirim.
 */

namespace App\Support;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Pengirim notifikasi multi-kanal untuk event penting sebuah order.
 */
class OrderNotifier
{
    /**
     * Kabari pelanggan bahwa pesanan dibuat dan menunggu pembayaran DP.
     */
    public function orderCreated(Order $order): void
    {
        $this->send(
            $order,
            "Pesanan {$order->number} diterima — SHOESHOP.ID",
            'Pesananmu sudah kami terima',
            'Terima kasih sudah memesan. Selesaikan pembayaran DP untuk memulai proses produksi.',
        );
    }

    /**
     * Kabari pelanggan bahwa DP atau pelunasan sudah diterima, dengan
     * subjek/isi yang menyesuaikan jenis pembayaran.
     */
    public function paymentReceived(Order $order, Payment $payment): void
    {
        $isDp = $payment->type === Payment::TYPE_DP;
        $amount = 'Rp '.number_format((int) $payment->amount, 0, ',', '.');

        $this->send(
            $order,
            ($isDp ? 'DP' : 'Pelunasan')." pesanan {$order->number} diterima — SHOESHOP.ID",
            $isDp ? 'Pembayaran DP diterima' : 'Pesanan sudah lunas',
            $isDp
                ? "Kami sudah menerima DP sebesar {$amount}. Pesananmu masuk ke tahap produksi."
                : "Pelunasan sebesar {$amount} sudah kami terima. Terima kasih.",
        );
    }

    /**
     * Kabari pelanggan bahwa status pengiriman berubah, opsional dengan catatan.
     */
    public function shipmentUpdated(Order $order, string $status, ?string $note = null): void
    {
        $detail = $note ? " Catatan: {$note}." : '';

        $this->send(
            $order,
            "Update pengiriman {$order->number} — SHOESHOP.ID",
            'Status pengiriman diperbarui',
            "Status pengiriman pesananmu sekarang: {$status}.{$detail}",
        );
    }

    /**
     * Kabari pelanggan bahwa tahap produksi internal sudah maju.
     */
    public function productionStageUpdated(Order $order, string $label): void
    {
        $this->send(
            $order,
            "Update produksi {$order->number} — SHOESHOP.ID",
            'Tahap produksi diperbarui',
            "Pesananmu sekarang berada di tahap: {$label}.",
        );
    }

    /**
     * Kirim satu notifikasi ke semua kanal aktif: email (bila user punya
     * alamat) lalu WhatsApp. Kegagalan email tidak menghentikan WhatsApp.
     */
    private function send(Order $order, string $subject, string $heading, string $body): void
    {
        $order->loadMissing('user');
        $email = $order->user?->email;

        if ($email) {
            try {
                Mail::to($email)->queue(new OrderMail(
                    $order,
                    $subject,
                    $heading,
                    $body,
                    route('sketch.orders'),
                ));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengantre email pesanan.', [
                    'order' => $order->number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->sendWhatsapp($order, "{$heading}\n\n{$body}\n\nPesanan: {$order->number}");
    }

    /**
     * Kirim WhatsApp via Fonnte bila token & nomor valid serta lolos rate limit.
     */
    private function sendWhatsapp(Order $order, string $message): void
    {
        $token = (string) config('services.fonnte.token');
        $phone = $this->normalizePhone((string) $order->phone);

        if ($token === '' || $phone === '') {
            return;
        }

        // Nomor diisi sendiri oleh pemesan, jadi bisa dipakai mengirim pesan ke
        // nomor orang lain. Batasi: maksimal satu pesan per order per menit dan
        // maksimal beberapa pesan per nomor per hari.
        if (! $this->whatsappAllowed($order, $phone)) {
            return;
        }

        try {
            Http::withHeaders(['Authorization' => $token])
                ->timeout(10)
                ->post((string) config('services.fonnte.url', 'https://api.fonnte.com/send'), [
                    'target' => $phone,
                    'message' => $message,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim WhatsApp pesanan.', [
                'order' => $order->number,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Cek kuota kirim: satu pesan per order per menit dan batas harian
     * per nomor. Mengembalikan true bila pesan boleh dikirim sekarang.
     */
    private function whatsappAllowed(Order $order, string $phone): bool
    {
        $perOrder = Cache::add('wa:order:'.$order->id, 1, now()->addMinute());

        if (! $perOrder) {
            return false;
        }

        $perPhoneKey = 'wa:phone:'.$phone.':'.now()->toDateString();
        $sent = (int) Cache::get($perPhoneKey, 0);
        $limit = (int) config('services.fonnte.max_per_day', 10);

        if ($sent >= $limit) {
            Log::warning('Batas WhatsApp harian per nomor tercapai.', ['phone' => $phone]);

            return false;
        }

        Cache::put($perPhoneKey, $sent + 1, now()->addDay());

        return true;
    }

    /**
     * Normalisasi nomor telepon Indonesia ke format 62xxx; string tanpa
     * digit dikembalikan sebagai string kosong.
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}
