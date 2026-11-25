<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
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
