<?php

/**
 * app/Http/Controllers/CheckoutController.php
 *
 * Menangani alur checkout: menampilkan halaman checkout, menghitung tarif
 * pengiriman, dan membuat pesanan baru dari keranjang session. Menerapkan
 * kunci anti double-submit, batas order per pengguna, serta pembuatan
 * tautan pembayaran DP.
 */

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Design;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentService;
use App\Shipping\ShippingRateService;
use App\Support\OrderNotifier;
use App\Support\OrderNumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola proses checkout dari keranjang hingga pembuatan pesanan.
 */
class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout berisi ringkasan keranjang, tarif ekspedisi
     * default, aturan pembayaran, dan alamat default pengguna.
     *
     * @param  Request  $request  Permintaan checkout.
     * @param  ShippingRateService  $rates  Layanan tarif pengiriman.
     * @return Response|JsonResponse
     */
    public function create(Request $request, ShippingRateService $rates): Response|JsonResponse
    {
        $items = array_values($request->session()->get('cart.items', []));

        if ($items === []) {
            if ($request->wantsJson()) {
                return response()->json(['items' => [], 'subtotal' => 0, 'redirect' => route('sketch.cart')]);
            }

            return Inertia::render('Sketch/Cart', ['items' => [], 'subtotal' => 0]);
        }

        $subtotal = $this->subtotal($items);
        $default = $request->user()->defaultAddress();

        $payload = [
            'expedisi' => $rates->fallbackRates(),
            'payment_rules' => [
                'dp_pct' => (int) config('payment.dp_percent', 50),
                'methods' => ['qris' => 'QRIS', 'virtual-account' => 'Virtual Account'],
            ],
            'subtotal' => $subtotal,
            'alamat_default' => [
                'penerima' => $default?->recipient_name ?: $request->user()->name,
                'hp' => $default?->phone ?: (string) $request->user()->phone,
                'alamat' => $default?->address ?: '',
                'kota' => $default?->city ?: '',
                'kode_pos' => $default?->postal_code ?: '',
                'catatan' => '',
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Sketch/Checkout', $payload);
    }

    /**
     * Menghitung opsi tarif pengiriman berdasarkan kode pos tujuan dari keranjang aktif.
     *
     * @param  Request  $request  Berisi postal_code (5 digit).
     * @param  ShippingRateService  $rates  Layanan tarif pengiriman.
     * @return JsonResponse Daftar pilihan tarif.
     */
    public function shippingRates(Request $request, ShippingRateService $rates): JsonResponse
    {
        $data = $request->validate([
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);

        $items = array_values($request->session()->get('cart.items', []));

        if ($items === []) {
            return response()->json(['message' => 'Keranjang masih kosong.', 'errors' => ['postal_code' => ['Keranjang masih kosong.']]], 422);
        }

        return response()->json($rates->ratesForPostal($data['postal_code'], $items));
    }

    /**
     * Membuat pesanan baru dari isi keranjang beserta item dan desainnya.
     * Menggunakan kunci cache per pengguna agar retry tidak membuat order ganda,
     * lalu memulai pembayaran DP dan mengirim notifikasi pesanan.
     *
     * @param  Request  $request  Data pengiriman, metode bayar, dan persetujuan ToS.
     * @param  ShippingRateService  $rates  Layanan tarif pengiriman.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, ShippingRateService $rates)
    {
        $items = array_values($request->session()->get('cart.items', []));
        if ($items === []) {
            return redirect()->route('sketch.cart')->with('error', 'Keranjang masih kosong.');
        }

        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'shipping_method' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9\-]+$/'],
            'payment_method' => ['required', 'in:qris,virtual-account'],
            'tos' => ['accepted'],
        ]);

        $data = Arr::except($data, ['tos']);

        // Kunci per user agar double-submit / retry tidak membuat dua order.
        $lock = Cache::lock('checkout:'.$request->user()->id, 30);

        if (! $lock->get()) {
            $message = 'Pesanan kamu sedang diproses. Tunggu sebentar lalu cek halaman pesanan.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $message, 'errors' => ['checkout' => [$message]]], 429);
            }

            return back()->withErrors(['checkout' => $message])->withInput();
        }

        try {
            // Baca ulang keranjang di dalam kunci: request kedua yang menunggu
            // akan melihat keranjang sudah kosong dan tidak membuat order baru.
            $items = array_values($request->session()->get('cart.items', []));

            if ($items === []) {
                if ($request->wantsJson()) {
                    return response()->json(['ok' => true, 'message' => 'Pesanan sudah dibuat.', 'redirect' => route('sketch.orders')]);
                }

                return redirect()->route('sketch.orders')->with('success', 'Pesanan sudah dibuat.');
            }

            if ($limit = $this->orderLimitError($request)) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => $limit, 'errors' => ['checkout' => [$limit]]], 422);
                }

                return back()->withErrors(['checkout' => $limit])->withInput();
            }

            $subtotal = $this->subtotal($items);
            $shipping = $rates->resolve($data['shipping_method'], $data['postal_code'], $items);

            if (! $shipping) {
                $message = 'Tarif pengiriman yang dipilih tidak tersedia. Muat ulang ongkir lalu coba lagi.';

                if ($request->wantsJson()) {
                    return response()->json(['message' => $message, 'errors' => ['shipping_method' => [$message]]], 422);
                }

                return back()->withErrors(['shipping_method' => $message])->withInput();
            }

            $total = $subtotal + $shipping['price'];

            $order = DB::transaction(function () use ($request, $data, $items, $subtotal, $shipping, $total) {
                $order = Order::create([
                    ...$data,
                    'number' => OrderNumberGenerator::next(),
                    'user_id' => $request->user()->id,
                    'shipping_courier' => $shipping['courier'] ?? null,
                    'shipping_service' => $shipping['service'] ?? null,
                    'shipping_etd' => $shipping['etd'] ?? null,
                    'shipping_price' => $shipping['price'],
                    'subtotal' => $subtotal,
                    'total' => $total,
                    'dp_amount' => (int) ceil($total * ((int) config('payment.dp_percent', 50) / 100)),
                    'status' => 'awaiting_payment',
                    'payment_status' => 'pending',
                ]);

                foreach ($items as $item) {
                    $designId = null;
                    if ($item['type'] === 'custom' && ! empty($item['design_signature'])) {
                        $design = Design::firstOrCreate(
                            ['signature' => $item['design_signature']],
                            ['model_slug' => $item['model_slug'], 'configuration' => $item['configuration']]
                        );
                        $designId = $design->id;
                    }
                    $fit = is_array($item['configuration']['fit'] ?? null) ? $item['configuration']['fit'] : null;

                    $order->items()->create([
                        'type' => $item['type'], 'model_slug' => $item['model_slug'], 'design_id' => $designId, 'design_signature' => $item['design_signature'] ?? null, 'name' => $item['name'],
                        'variant_summary' => $item['variant_summary'], 'configuration' => $item['configuration'],
                        'fit' => $fit,
                        'foot_photo_path' => $fit['foot_photo_path'] ?? null,
                        'fit_notes' => $fit['notes'] ?? null,
                        'size' => $item['size'], 'quantity' => $item['qty'], 'base_price' => $item['base_price'],
                        'add_ons' => $item['add_ons'], 'unit_total' => $item['unit_total'],
                    ]);
                }

                return $order;
            });

            $request->session()->forget('cart.items');
            // Persist segera supaya request duplikat melihat keranjang kosong.
            $request->session()->save();
        } finally {
            $lock->release();
        }

        $payment = null;
        $paymentError = null;

        try {
            $payment = app(PaymentService::class)->startDp($order);
        } catch (PaymentGatewayException $e) {
            $paymentError = $e->getMessage();
            Log::warning('Order dibuat tanpa tautan pembayaran.', [
                'order' => $order->number,
                'error' => $e->getMessage(),
            ]);
        }

        app(OrderNotifier::class)->orderCreated($order);

        $message = $payment?->redirect_url
            ? "Pesanan {$order->number} dibuat. Lanjutkan pembayaran DP."
            : "Pesanan {$order->number} dibuat, tetapi tautan pembayaran belum tersedia. Coba lagi dari halaman pesanan atau hubungi admin.";

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'order' => $order->number,
                'payment_url' => $payment?->redirect_url,
                'message' => $message,
                'redirect' => $payment?->redirect_url ? null : route('sketch.orders'),
            ]);
        }

        if ($payment?->redirect_url) {
            return redirect()->away($payment->redirect_url);
        }

        return redirect()
            ->route('sketch.orders')
            ->with($paymentError ? 'error' : 'success', $message);
    }

    /**
     * Menghitung subtotal pesanan dari total unit tiap item dikali qty.
     *
     * @param  array  $items  Daftar item keranjang.
     * @return int Subtotal harga.
     */
    private function subtotal(array $items): int
    {
        return array_sum(array_map(fn (array $item) => $item['unit_total'] * $item['qty'], $items));
    }

    /**
     * Memeriksa batas jumlah pesanan aktif per pengguna dan kuota produksi harian.
     * Mengembalikan pesan penolakan jika salah satu batas terlampaui.
     *
     * @param  Request  $request  Permintaan checkout untuk menghitung order aktif.
     * @return string|null Pesan error atau null bila masih boleh checkout.
     */
    private function orderLimitError(Request $request): ?string
    {
        $maxActive = (int) config('shop.max_active_orders_per_user', 0);

        if ($maxActive > 0) {
            $active = $request->user()->orders()
                ->whereIn('status', ['awaiting_payment', 'production', 'ready_to_ship'])
                ->count();

            if ($active >= $maxActive) {
                return "Kamu masih punya {$active} pesanan aktif. Selesaikan atau batalkan salah satunya sebelum membuat pesanan baru.";
            }
        }

        $daily = (int) config('shop.daily_production_capacity', 0);

        if ($daily > 0) {
            // Hanya order yang sudah berkomitmen (DP/lunas) yang memakai kuota
            // produksi. Order yang masih menunggu pembayaran tidak boleh
            // menghabiskan kapasitas harian toko.
            $today = Order::query()
                ->whereDate('created_at', today())
                ->where('status', '!=', 'cancelled')
                ->whereIn('payment_status', ['dp_paid', 'paid'])
                ->count();

            if ($today >= $daily) {
                return 'Kuota produksi hari ini sudah penuh. Silakan coba lagi besok.';
            }
        }

        return null;
    }
}
