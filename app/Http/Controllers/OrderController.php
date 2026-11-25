<?php

namespace App\Http\Controllers;

use App\Enums\ProductionStage;
use App\Models\Order;
use App\Models\Payment;
use App\Shipping\ShipmentTracker;
use App\Support\DemoMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request, ShipmentTracker $tracker): Response|JsonResponse
    {
        $demoEnabled = DemoMode::enabled();

        $orders = $request->user()->orders()
            ->with(['items', 'shipment.events', 'payments'])
            ->latest()
            ->get()
            ->map(function (Order $order) use ($tracker, $demoEnabled) {
                // Data lama (dibuat sebelum kolom production_stage ada) tetap tampil benar.
                $stage = $order->production_stage ?? ProductionStage::fromLegacyOrderStatus($order->status);
                $settlementAmount = max(0, (int) $order->total - (int) $order->dp_amount);
                $settlementUnlocked = $stage->isAtLeast(ProductionStage::ReadyToShip);
                $pending = $order->payments
                    ->where('status', Payment::STATUS_PENDING)
                    ->sortByDesc('id')
                    ->first();
                $pendingUrl = $pending?->redirect_url
                    && (! $pending->expires_at || $pending->expires_at->isFuture())
                    ? $pending->redirect_url
                    : null;

                return [
                    'id' => $order->number,
                    'order_id' => $order->id,
                    'tgl' => $order->created_at->toDateString(),
                    'status' => $order->status,
                    'payment_status' => $order->payment_status,
                    'shipping_method' => $order->shipping_method,
                    'items' => $order->items->map(fn ($item) => ['n' => $item->name, 'size' => $item->size, 'qty' => $item->quantity, 'price' => $item->unit_total])->all(),
                    'tagihan' => ['total' => $order->total, 'dp' => $order->dp_amount, 'lunas' => $order->payment_status === 'paid', 'pelunasan_sisa' => $order->payment_status === 'paid' ? 0 : $settlementAmount],
                    'payment' => [
                        'status' => $order->payment_status,
                        'provider' => $order->payment_provider,
                        'dp_amount' => (int) $order->dp_amount,
                        'settlement_amount' => $settlementAmount,
                        'can_pay_dp' => $order->payment_status === 'pending' && $order->status !== 'cancelled' && (int) $order->dp_amount > 0,
                        'can_pay_settlement' => $order->payment_status === 'dp_paid' && $order->status !== 'cancelled' && $settlementUnlocked && $settlementAmount > 0,
                        'settlement_unlocked' => $settlementUnlocked,
                        'pending_url' => $pendingUrl,
                        'expires_at' => optional($pending?->expires_at)->toIso8601String(),
                    ],
                    'payments' => $order->payments
                        ->sortByDesc('id')
                        ->values()
                        ->map(fn (Payment $payment) => [
                            'id' => $payment->id,
                            'type' => $payment->type,
                            'status' => $payment->status,
                            'amount' => (int) $payment->amount,
                            'provider' => $payment->provider,
                            'paid_at' => optional($payment->paid_at)->toIso8601String(),
                            'created_at' => optional($payment->created_at)->toIso8601String(),
                        ])
                        ->all(),
                    'tracking' => $tracker->timelinePayload($order),
                    'stage' => $stage->value,
                    'stage_label' => $stage->label(),
                    'cancelled' => $order->status === 'cancelled',
                    'cancelled_at' => optional($order->cancelled_at)->toIso8601String(),
                    'cancel_reason' => $order->cancel_reason,
                    'demo' => [
                        'enabled' => $demoEnabled,
                        'advance_url' => route('demo.orders.advance', $order),
                    ],
                ];
            });

        $payload = [
            'orders' => $orders,
            'tracking_meta' => [
                'provider' => $tracker->managerName(),
                'auto_sync' => $tracker->canAutoSync(),
            ],
        ];

        // SPA statis mengambil data lewat jalur JSON, bukan props Inertia.
        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Sketch/OrderDashboard', $payload);
    }

    public function cancel(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 403);

        if ($order->status === 'cancelled') {
            return $this->cancelResponse($request, true, 'Pesanan sudah dibatalkan.');
        }

        if ($order->status !== 'awaiting_payment' || $order->payment_status !== 'pending') {
            return $this->cancelResponse($request, false, 'Pesanan sudah masuk produksi dan tidak dapat dibatalkan sendiri. Hubungi admin.');
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $data) {
            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $data['reason'] ?? 'Dibatalkan oleh customer.',
            ]);

            $order->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update(['status' => Payment::STATUS_EXPIRED]);
        });

        return $this->cancelResponse($request, true, 'Pesanan dibatalkan.');
    }

    private function cancelResponse(Request $request, bool $ok, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
