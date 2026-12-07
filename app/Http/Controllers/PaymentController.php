<?php

/**
 * app/Http/Controllers/PaymentController.php
 *
 * Memulai pembayaran DP dan pelunasan untuk pesanan, menyinkronkan status
 * pembayaran, serta menerima notifikasi webhook dari gateway Midtrans.
 */

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Mengelola pembayaran DP/pelunasan dan callback gateway pembayaran.
 */
class PaymentController extends Controller
{
    /**
     * Memulai pembayaran uang muka (DP) untuk pesanan milik pengguna.
     *
     * @param  Request  $request  Permintaan pembayaran.
     * @param  Order  $order  Pesanan yang dibayar.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return JsonResponse|RedirectResponse
     */
    public function payDp(Request $request, Order $order, PaymentService $service): JsonResponse|RedirectResponse
    {
        return $this->startPayment($request, $order, $service, Payment::TYPE_DP);
    }

    /**
     * Memulai pembayaran pelunasan sisa tagihan untuk pesanan milik pengguna.
     *
     * @param  Request  $request  Permintaan pembayaran.
     * @param  Order  $order  Pesanan yang dibayar.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return JsonResponse|RedirectResponse
     */
    public function paySettlement(Request $request, Order $order, PaymentService $service): JsonResponse|RedirectResponse
    {
        return $this->startPayment($request, $order, $service, Payment::TYPE_SETTLEMENT);
    }

    /**
     * Menyinkronkan status pembayaran tertunda dengan gateway pembayaran.
     *
     * @param  Request  $request  Permintaan sinkronisasi.
     * @param  Order  $order  Pesanan yang diperiksa.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return JsonResponse Status pembayaran terbaru.
     */
    public function sync(Request $request, Order $order, PaymentService $service): JsonResponse
    {
        $this->ensureOwner($request, $order);

        $payment = $order->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->latest()
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Tidak ada pembayaran yang menunggu.'], 404);
        }

        try {
            return response()->json($service->syncPayment($payment));
        } catch (PaymentGatewayException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Menerima webhook notifikasi pembayaran dari gateway Midtrans.
     * Memvalidasi dan memproses update status, menolak bila signature tidak sah.
     *
     * @param  Request  $request  Payload notifikasi dari gateway.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return JsonResponse Hasil pemrosesan notifikasi.
     */
    public function notification(Request $request, PaymentService $service): JsonResponse
    {
        try {
            $result = $service->handleNotification($request->all());
        } catch (PaymentGatewayException $e) {
            Log::warning('Notifikasi Midtrans ditolak.', ['error' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => $e->getMessage()], 403);
        }

        if (($result['reason'] ?? null) === 'amount_mismatch') {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    /**
     * Alur umum memulai pembayaran: memastikan kepemilikan, membuat payment
     * sesuai tipe (DP/pelunasan), lalu mengembalikan tautan pembayaran gateway.
     *
     * @param  Request  $request  Permintaan pembayaran.
     * @param  Order  $order  Pesanan yang dibayar.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @param  string  $type  Tipe pembayaran (dp atau settlement).
     * @return JsonResponse|RedirectResponse
     */
    private function startPayment(Request $request, Order $order, PaymentService $service, string $type): JsonResponse|RedirectResponse
    {
        $this->ensureOwner($request, $order);

        try {
            $payment = $type === Payment::TYPE_DP
                ? $service->startDp($order)
                : $service->startSettlement($order);
        } catch (PaymentGatewayException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'payment_url' => $payment->redirect_url,
                'payment' => [
                    'id' => $payment->id,
                    'type' => $payment->type,
                    'status' => $payment->status,
                    'amount' => $payment->amount,
                ],
            ]);
        }

        if (! $payment->redirect_url) {
            return back()->with('error', 'Tautan pembayaran belum tersedia.');
        }

        return redirect()->away($payment->redirect_url);
    }

    /**
     * Memastikan pesanan hanya bisa diakses pemiliknya (403 bila bukan).
     *
     * @param  Request  $request  Permintaan pembawa user.
     * @param  Order  $order  Pesanan yang diperiksa.
     */
    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 403);
    }
}
