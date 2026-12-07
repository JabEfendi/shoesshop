<?php

/**
 * app/Http/Controllers/InvoiceController.php
 *
 * Menyajikan halaman invoice pesanan (view HTML siap cetak) dengan
 * pemeriksaan kepemilikan serta header anti-cache dan anti-index.
 */

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Menampilkan invoice pesanan kepada pemilik atau admin.
 */
class InvoiceController extends Controller
{
    /**
     * Menampilkan invoice pesanan beserta item, pembayaran, pengiriman, dan user.
     * Hanya pemilik pesanan atau admin yang boleh mengakses.
     *
     * @param  Request  $request  Permintaan pembawa user.
     * @param  Order  $order  Pesanan yang invoice-nya diminta.
     * @return Response Respons view invoices.order tanpa cache.
     */
    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->is_admin || (int) $order->user_id === (int) $user->id),
            403,
        );

        $order->load(['items', 'payments', 'shipment', 'user']);

        return response()
            ->view('invoices.order', [
                'order' => $order,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
