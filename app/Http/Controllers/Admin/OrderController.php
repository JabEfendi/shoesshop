<?php

/**
 * app/Http/Controllers/Admin/OrderController.php
 *
 * Panel admin untuk mengelola pesanan: daftar & pencarian, penugasan
 * pengiriman, pembaruan status pengiriman & tahap produksi, penandaan
 * pembayaran lunas manual, pembatalan, dan pengunduhan foto kaki.
 */

namespace App\Http\Controllers\Admin;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentService;
use App\Shipping\ShipmentTracker;
use App\Shipping\ShippingConfig;
use App\Support\OrderNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menyediakan operasi admin untuk pengelolaan pesanan.
 */
class OrderController extends Controller
{
    /**
     * Menampilkan daftar pesanan admin dengan filter pencarian dan tahap
     * produksi, beserta statistik ringkas dan opsi pilihan.
     *
     * @param  Request  $request  Permintaan berisi filter q dan stage.
     * @param  ShipmentTracker  $tracker  Pelacak pengiriman.
     * @return Response|JsonResponse
     */
    public function index(Request $request, ShipmentTracker $tracker): Response|JsonResponse
    {
        $payload = $this->payload($tracker, $request);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Admin/Orders', $payload);
    }

    /**
     * Menugaskan kurir, layanan, nomor resi, dan biaya pengiriman ke pesanan.
     * Memvalidasi nomor resi lalu mengirim notifikasi bila resi terisi.
     *
     * @param  Request  $request  Data pengiriman dari form admin.
     * @param  Order  $order  Pesanan yang diberi pengiriman.
     * @param  ShipmentTracker  $tracker  Pelacak pengiriman.
     * @return RedirectResponse|JsonResponse
     */
    public function assignShipment(Request $request, Order $order, ShipmentTracker $tracker): RedirectResponse|JsonResponse
    {
        if ($order->status === 'cancelled') {
            return $this->failed($request, 'Pesanan sudah dibatalkan. Data pengiriman tidak bisa diubah.');
        }

        $data = $request->validate([
            'courier' => ['required', 'string', Rule::in(array_keys(config('shipping.couriers', [])))],
            'service' => ['nullable', 'string', 'max:12'],
            'tracking_number' => ['nullable', 'string', 'max:40'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);

        if ($error = ShippingConfig::trackingNumberError($data['tracking_number'] ?? null)) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $error, 'errors' => ['tracking_number' => [$error]]], 422);
            }

            return back()->withErrors(['tracking_number' => $error]);
        }

        $tracker->assign($order, [
            'courier' => $data['courier'],
            'service' => filled($data['service'] ?? null) ? strtoupper($data['service']) : null,
            'tracking_number' => ShippingConfig::cleanTrackingNumber($data['tracking_number'] ?? null),
            'shipping_cost' => $data['shipping_cost'] ?? null,
        ]);

        if (filled($data['tracking_number'] ?? null)) {
            app(OrderNotifier::class)->shipmentUpdated($order, 'Paket diserahkan ke '.$data['courier'], 'Nomor resi sudah tersedia.');
        }

        return $this->done($request, "Data pengiriman {$order->number} tersimpan.");
    }

    /**
     * Memperbarui status pengiriman pesanan beserta catatan dan lokasi.
     * Wajib memiliki data pengiriman dan mengirim notifikasi pembaruan.
     *
     * @param  Request  $request  Berisi status, catatan, dan lokasi.
     * @param  Order  $order  Pesanan yang statusnya diperbarui.
     * @param  ShipmentTracker  $tracker  Pelacak pengiriman.
     * @return RedirectResponse|JsonResponse
     */
    public function updateStatus(Request $request, Order $order, ShipmentTracker $tracker): RedirectResponse|JsonResponse
    {
        if ($order->status === 'cancelled') {
            return $this->failed($request, 'Pesanan sudah dibatalkan. Status pengiriman tidak bisa diubah.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'note' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $order->shipment) {
            return $this->failed($request, 'Isi kurir & resi dulu sebelum mengubah status pengiriman.');
        }

        $tracker->updateStatus(
            $order->shipment,
            ShipmentStatus::from($data['status']),
            $data['note'] ?? null,
            null,
            'manual',
        );

        if (filled($data['location'] ?? null)) {
            $order->shipment->events()->latest('id')->first()?->update(['location' => $data['location']]);
        }

        app(OrderNotifier::class)->shipmentUpdated(
            $order,
            ShipmentStatus::from($data['status'])->label(),
            $data['note'] ?? null,
        );

        return $this->done($request, "Status {$order->number} diperbarui.");
    }

    /**
     * Memperbarui tahap produksi pesanan (mis. potong, jahit, QC) dan
     * mengirim notifikasi pembaruan tahap.
     *
     * @param  Request  $request  Berisi tahap produksi baru.
     * @param  Order  $order  Pesanan yang tahapnya diperbarui.
     * @param  ShipmentTracker  $tracker  Pelacak produksi.
     * @return RedirectResponse|JsonResponse
     */
    public function updateStage(Request $request, Order $order, ShipmentTracker $tracker): RedirectResponse|JsonResponse
    {
        if ($order->status === 'cancelled') {
            return $this->failed($request, 'Pesanan sudah dibatalkan. Tahap produksi tidak bisa diubah.');
        }

        $data = $request->validate([
            'stage' => ['required', Rule::enum(ProductionStage::class)],
        ]);

        $stage = ProductionStage::from($data['stage']);
        $tracker->advanceProduction($order, $stage);

        app(OrderNotifier::class)->productionStageUpdated($order, $stage->label());

        return $this->done($request, "Tahap produksi {$order->number} diperbarui.");
    }

    /**
     * Menandai pembayaran (DP atau pelunasan) pesanan sebagai lunas secara manual
     * oleh admin, mencatat admin yang menandai.
     *
     * @param  Request  $request  Berisi tipe pembayaran dan catatan.
     * @param  Order  $order  Pesanan yang pembayarannya ditandai.
     * @param  PaymentService  $service  Layanan pembayaran.
     * @return RedirectResponse|JsonResponse
     */
    public function markPayment(Request $request, Order $order, PaymentService $service): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([Payment::TYPE_DP, Payment::TYPE_SETTLEMENT])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->markPaidManually($order, $data['type'], $request->user()->id, $data['note'] ?? null);
        } catch (PaymentGatewayException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, "Pembayaran {$order->number} ditandai lunas.");
    }

    /**
     * Membatalkan pesanan dari sisi admin beserta alasan pembatalannya.
     * Menolak pembatalan pesanan yang sudah selesai dan menggugurkan
     * seluruh payment yang masih pending.
     *
     * @param  Request  $request  Berisi alasan pembatalan opsional.
     * @param  Order  $order  Pesanan yang dibatalkan.
     * @return RedirectResponse|JsonResponse
     */
    public function cancel(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($order->status === 'cancelled') {
            return $this->failed($request, 'Pesanan sudah dibatalkan.');
        }

        if ($order->status === 'completed') {
            return $this->failed($request, 'Pesanan selesai tidak dapat dibatalkan. Proses retur terpisah.');
        }

        DB::transaction(function () use ($order, $data) {
            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => filled($data['reason'] ?? null) ? $data['reason'] : 'Dibatalkan oleh admin.',
            ]);

            $order->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update(['status' => Payment::STATUS_EXPIRED]);
        });

        return $this->done($request, "Pesanan {$order->number} dibatalkan.");
    }

    /**
     * Foto kaki bersifat privat; hanya admin yang boleh mengunduhnya.
     * Memastikan item benar milik pesanan dan path file aman sebelum diunduh.
     *
     * @param  Order  $order  Pesanan pemilik item.
     * @param  OrderItem  $item  Item pesanan yang foto kakinya diminta.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function footPhoto(Order $order, OrderItem $item)
    {
        abort_unless($item->order_id === $order->id, 404);

        $path = (string) $item->foot_photo_path;
        abort_if($path === '' || str_contains($path, '..'), 404);

        $disk = Storage::disk('local')->exists($path)
            ? 'local'
            : (Storage::disk('public')->exists($path) ? 'public' : null);

        abort_unless($disk, 404);

        return Storage::disk($disk)->download($path);
    }

    /**
     * Payload dipakai dua jalur: props Inertia (SSR/test) dan JSON untuk SPA statis.
     * Menyusun data pesanan terpaginasikan, statistik, filter, dan opsi pilihan.
     *
     * @param  ShipmentTracker  $tracker  Pelacak pengiriman.
     * @param  Request  $request  Permintaan berisi filter pencarian dan tahap.
     * @return array Payload daftar pesanan admin.
     */
    private function payload(ShipmentTracker $tracker, Request $request): array
    {
        $search = trim((string) $request->query('q', ''));
        $stage = (string) $request->query('stage', 'all');
        $perPage = 25;

        $query = Order::query()
            ->with(['user:id,name,email', 'items', 'shipment.events'])
            ->latest();

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($inner) use ($like) {
                $inner->where('number', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhereHas('shipment', fn ($shipment) => $shipment->where('tracking_number', 'like', $like));
            });
        }

        $validStages = array_map(fn (ProductionStage $value) => $value->value, ProductionStage::cases());

        if ($stage !== '' && $stage !== 'all' && in_array($stage, $validStages, true)) {
            $query->where('production_stage', $stage);
        }

        $paginator = $query->paginate($perPage)->withQueryString();
        $orders = $paginator->getCollection()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'created_at' => $order->created_at?->toDateString(),
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'dp_amount' => $order->dp_amount,
                'dp_paid_at' => $order->dp_paid_at?->toIso8601String(),
                'paid_at' => $order->paid_at?->toIso8601String(),
                'customer' => [
                    'name' => $order->recipient_name,
                    'email' => $order->user?->email,
                    'phone' => $order->phone,
                    'city' => $order->city,
                ],
                'items' => $order->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'size' => $item->size,
                    'qty' => $item->quantity,
                    'total' => $item->unit_total,
                    'fit' => $item->fit,
                    'fit_notes' => $item->fit_notes,
                    'foot_photo_url' => $item->foot_photo_path
                        ? route('admin.orders.foot-photo', ['order' => $order, 'item' => $item])
                        : null,
                ])->all(),
                'total' => $order->total,
                'stage' => $order->production_stage?->value ?? ProductionStage::Queued->value,
                'stage_label' => ($order->production_stage ?? ProductionStage::Queued)->label(),
                'shipment' => $order->shipment ? $tracker->shipmentPayload($order->shipment) : null,
            ]);

        $user = request()->user();

        return [
            'orders' => $orders,
            'stats' => [
                'total' => Order::query()->count(),
                'ready_to_ship' => Order::query()->where('production_stage', ProductionStage::ReadyToShip->value)->count(),
                'shipped' => Order::query()->where('production_stage', ProductionStage::Shipped->value)->count(),
                'delivered' => Order::query()->where('production_stage', ProductionStage::Delivered->value)->count(),
            ],
            'filters' => ['q' => $search, 'stage' => $stage],
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'options' => [
                'couriers' => ShippingConfig::courierOptions(),
                'stages' => ProductionStage::options(),
                'statuses' => ShipmentStatus::options(),
            ],
            'tracking_meta' => [
                'provider' => $tracker->managerName(),
                'auto_sync' => $tracker->canAutoSync(),
            ],
            'me' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
        ];
    }

    /**
     * Mengemas respons sukses operasi admin dalam bentuk JSON atau redirect.
     *
     * @param  Request  $request  Permintaan asal.
     * @param  string  $message  Pesan sukses yang ditampilkan.
     * @return RedirectResponse|JsonResponse
     */
    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Mengemas respons gagal operasi admin dalam bentuk JSON atau redirect.
     *
     * @param  Request  $request  Permintaan asal.
     * @param  string  $message  Pesan error yang ditampilkan.
     * @return RedirectResponse|JsonResponse
     */
    private function failed(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
