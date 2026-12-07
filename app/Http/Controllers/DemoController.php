<?php

/**
 * app/Http/Controllers/DemoController.php
 *
 * Menyediakan alur simulasi untuk mode demo: membayar, menggagalkan, serta
 * memajukan tahap produksi dan pengiriman pesanan tanpa gateway atau panel
 * admin sungguhan. Seluruh aksi hanya aktif bila DemoMode diaktifkan.
 */

namespace App\Http\Controllers;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentService;
use App\Shipping\ShipmentTracker;
use App\Support\DemoMode;
use App\Support\OrderNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mengelola simulasi pembayaran dan progres pesanan dalam mode demo.
 */
class DemoController extends Controller
{
    /**
     * Menampilkan halaman simulasi pembayaran untuk sebuah payment demo.
     * Memastikan mode demo aktif, payment milik pengguna, dan provider demo.
     *
     * @param  Request  $request  Permintaan tampilan.
     * @param  Payment  $payment  Payment demo yang ditampilkan.
     * @return View Halaman payments.demo.
     */
    public function showPayment(Request $request, Payment $payment): View
    {
        $this->ensureEnabled();

        $payment->loadMissing('order.items');
        $order = $payment->order;

        $this->ensureOwner($request, $order);
        abort_unless($payment->provider === 'demo', 404);

        return view('payments.demo', [
            'payment' => $payment,
            'order' => $order,
        ]);
    }

    /**
     * Mensimulasikan pembayaran berhasil: menandai payment lunas via
     * PaymentService tanpa melalui gateway Midtrans.
     *
     * @param  Request  $request  Permintaan simulasi bayar.
     * @param  Payment  $payment  Payment demo yang dibayar.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return RedirectResponse Redirect ke halaman pembayaran demo.
     */
    public function pay(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $this->ensureEnabled();

        $payment->loadMissing('order');
        $this->ensureOwner($request, $payment->order);
        abort_unless($payment->provider === 'demo', 404);

        if ($payment->status === Payment::STATUS_PAID) {
            return redirect()->route('demo.payments.show', $payment);
        }

        if ($payment->status !== Payment::STATUS_PENDING) {
            return redirect()
                ->route('demo.payments.show', $payment)
                ->with('demo_error', 'Pembayaran demo ini sudah tidak aktif. Buat pembayaran baru dari dashboard.');
        }

        try {
            $service->markPaidManually(
                $payment->order,
                $payment->type,
                null,
                'Demo: pembayaran disimulasikan tanpa Midtrans.',
            );
        } catch (PaymentGatewayException $e) {
            return redirect()
                ->route('demo.payments.show', $payment)
                ->with('demo_error', $e->getMessage());
        }

        return redirect()->route('demo.payments.show', $payment);
    }

    /**
     * Mensimulasikan pembayaran gagal dengan menandai payment demo sebagai failed.
     *
     * @param  Request  $request  Permintaan simulasi gagal.
     * @param  Payment  $payment  Payment demo yang digagalkan.
     * @return RedirectResponse Redirect ke halaman pembayaran demo.
     */
    public function fail(Request $request, Payment $payment): RedirectResponse
    {
        $this->ensureEnabled();

        $payment->loadMissing('order');
        $this->ensureOwner($request, $payment->order);
        abort_unless($payment->provider === 'demo', 404);

        if ($payment->status === Payment::STATUS_PENDING) {
            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'note' => 'Demo: pembayaran disimulasikan gagal.',
            ]);
        }

        return redirect()->route('demo.payments.show', $payment);
    }

    /**
     * Tombol presentasi untuk menaikkan tahap produksi dan pengiriman
     * tanpa membuka panel admin.
     *
     * @param  Request  $request  Permintaan pemicu progres.
     * @param  Order  $order  Pesanan yang dimajukan.
     * @param  ShipmentTracker  $tracker  Pelacak produksi dan pengiriman.
     * @return JsonResponse|RedirectResponse
     */
    public function advanceOrder(Request $request, Order $order, ShipmentTracker $tracker): JsonResponse|RedirectResponse
    {
        $this->ensureEnabled();
        $this->ensureOwner($request, $order);

        if ($order->status === 'cancelled') {
            return $this->done($request, false, 'Pesanan sudah dibatalkan.');
        }

        if (! in_array($order->payment_status, ['dp_paid', 'paid'], true)) {
            return $this->done($request, false, 'Pembayaran DP belum diterima.');
        }

        $order->loadMissing('shipment');
        $stage = $order->production_stage ?? ProductionStage::Queued;

        if ($stage->isAtLeast(ProductionStage::ReadyToShip)) {
            if (! $order->shipment) {
                $tracker->assign($order, [
                    'provider' => 'demo',
                    'courier' => 'jne',
                    'service' => 'REG',
                    'tracking_number' => 'DEMO'.strtoupper(Str::random(8)),
                    'shipping_cost' => $order->shipping_price,
                ]);

                return $this->done($request, true, 'Paket demo diserahkan ke JNE.');
            }

            $next = match ($order->shipment->status) {
                ShipmentStatus::Pending => ShipmentStatus::PickedUp,
                ShipmentStatus::PickedUp => ShipmentStatus::InTransit,
                ShipmentStatus::InTransit => ShipmentStatus::OutForDelivery,
                ShipmentStatus::OutForDelivery => ShipmentStatus::Delivered,
                default => null,
            };

            if (! $next) {
                return $this->done($request, false, 'Pesanan demo sudah diterima.');
            }

            $tracker->updateStatus(
                $order->shipment,
                $next,
                'Demo: '.$next->label().'.',
                null,
                'demo',
            );

            return $this->done($request, true, 'Status pengiriman demo: '.$next->label().'.');
        }

        $next = match ($stage) {
            ProductionStage::Queued => ProductionStage::Cutting,
            ProductionStage::Cutting => ProductionStage::Stitching,
            ProductionStage::Stitching => ProductionStage::Soling,
            ProductionStage::Soling => ProductionStage::QualityControl,
            ProductionStage::QualityControl => ProductionStage::ReadyToShip,
            default => null,
        };

        if (! $next) {
            return $this->done($request, false, 'Tahap demo sudah selesai.');
        }

        $tracker->advanceProduction($order, $next);
        app(OrderNotifier::class)->productionStageUpdated($order, $next->label());

        return $this->done($request, true, 'Tahap produksi demo: '.$next->label().'.');
    }

    /**
     * Mencegah akses demo bila mode demo tidak diaktifkan.
     * Melempar 404 jika DemoMode mati.
     */
    private function ensureEnabled(): void
    {
        abort_unless(DemoMode::enabled(), 404);
    }

    /**
     * Memastikan pesanan hanya bisa diakses pemiliknya.
     * Melempar 403 jika user bukan pemilik order.
     *
     * @param  Request  $request  Permintaan pembawa user.
     * @param  Order  $order  Pesanan yang diperiksa.
     */
    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 403);
    }

    /**
     * Mengemas respons selesai aksi demo dalam bentuk JSON atau redirect
     * dengan pesan sukses/error.
     *
     * @param  Request  $request  Permintaan asal.
     * @param  bool  $ok  Status berhasil atau gagal aksi.
     * @param  string  $message  Pesan yang ditampilkan.
     * @return JsonResponse|RedirectResponse
     */
    private function done(Request $request, bool $ok, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
