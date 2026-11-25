<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function payDp(Request $request, Order $order, PaymentService $service): JsonResponse|RedirectResponse
    {
        return $this->startPayment($request, $order, $service, Payment::TYPE_DP);
    }

    public function paySettlement(Request $request, Order $order, PaymentService $service): JsonResponse|RedirectResponse
    {
        return $this->startPayment($request, $order, $service, Payment::TYPE_SETTLEMENT);
    }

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

    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 403);
    }
}
