{{-- resources/views/invoices/order.blade.php: template invoice pesanan (HTML siap cetak/PDF) - data penagihan, pengiriman, rincian item, total, dan riwayat pembayaran. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Invoice {{ $order->number }} — SHOESHOP.ID</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #f3eee1;
            color: #2e2f24;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            line-height: 1.6;
        }
        .sheet {
            width: 100%;
            max-width: 820px;
            margin: 0 auto;
            padding: 40px;
            background: #fffdf8;
            border: 1px solid rgba(46, 47, 36, .12);
            border-radius: 8px;
        }
        .top { display: flex; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
        .brand { font-size: 20px; font-weight: 800; letter-spacing: -.04em; }
        .brand span { color: #a8853f; }
        .brand small { display: block; margin-top: 4px; font-size: 8.5px; letter-spacing: .16em; color: #64634f; font-weight: 600; }
        .meta { text-align: right; }
        .meta h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: .04em; text-transform: uppercase; }
        .muted { color: #64634f; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 28px 0; }
        .label { font-size: 9.5px; letter-spacing: .14em; text-transform: uppercase; color: #8a857a; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 10px 8px; text-align: left; border-bottom: 1px solid rgba(46, 47, 36, .1); vertical-align: top; }
        th { font-size: 9.5px; letter-spacing: .12em; text-transform: uppercase; color: #64634f; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .totals { width: 300px; margin-left: auto; margin-top: 16px; }
        .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
        .totals .grand { border-top: 1px solid rgba(46, 47, 36, .2); margin-top: 4px; padding-top: 10px; font-size: 15px; font-weight: 700; }
        .totals .paid { color: #4c6338; }
        .totals .due { color: #b7410e; font-weight: 700; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; letter-spacing: .04em; background: rgba(91, 71, 68, .1); }
        .badge.paid { background: rgba(76, 99, 56, .15); color: #40552f; }
        .badge.dp { background: rgba(227, 181, 82, .22); color: #7a5a14; }
        .badge.pending { background: rgba(183, 65, 14, .12); color: #9a360c; }
        .actions { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; gap: 12px; }
        .button { display: inline-block; padding: 9px 16px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 12px; }
        .button.primary { background: #2e2f24; color: #fff; border: 0; cursor: pointer; }
        .button.ghost { background: transparent; color: #5b4744; border: 1px solid rgba(91, 71, 68, .4); }
        .note { margin-top: 28px; padding-top: 16px; border-top: 1px solid rgba(46, 47, 36, .1); font-size: 11px; color: #64634f; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; border-radius: 0; padding: 0; max-width: none; }
            .actions { display: none; }
        }
        @media (max-width: 640px) {
            .sheet { padding: 24px; }
            .grid { grid-template-columns: 1fr; }
            .meta { text-align: left; }
        }
    </style>
</head>
<body>
    @php
        $paid = (int) $order->payments->where('status', 'paid')->sum('amount');
        $remaining = max(0, (int) $order->total - $paid);
        $badge = match ($order->payment_status) {
            'paid' => ['paid', 'Lunas'],
            'dp_paid' => ['dp', 'DP dibayar'],
            'pending' => ['pending', 'Menunggu pembayaran'],
            default => ['', ucfirst($order->payment_status)],
        };
            $paymentType = fn (string $type) => $type === 'dp' ? 'DP' : 'Pelunasan';
        $paymentStatus = fn (string $status) => match ($status) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
            'refunded' => 'Dikembalikan',
            default => ucfirst($status),
        };
    @endphp

    {{-- Tombol aksi: kembali ke daftar pesanan dan cetak/simpan sebagai PDF. --}}
    <div class="actions">
        <a href="{{ url('/sketch/account/orders') }}" class="button ghost">Kembali ke pesanan</a>
        <button type="button" class="button primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <main class="sheet">
        <div class="top">
            <div>
                <div class="brand">SHOE<span>SHOP</span>.ID<small>DAILY CASUAL LEATHER</small></div>
                <div class="muted" style="margin-top: 12px;">
                    Handmade in Indonesia<br>
                    Goodyear Welt Construction
                </div>
            </div>
            <div class="meta">
                <h1>Invoice</h1>
                <div><b>{{ $order->number }}</b></div>
                <div class="muted">{{ $order->created_at?->translatedFormat('d F Y') }}</div>
                <div style="margin-top: 8px;"><span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span></div>
            </div>
        </div>

        <div class="grid">
            <div>
                <div class="label">Ditagihkan kepada</div>
                <div><b>{{ $order->recipient_name }}</b></div>
                <div class="muted">{{ $order->phone }}</div>
                <div class="muted">{{ $order->user?->email }}</div>
            </div>
            <div>
                <div class="label">Alamat pengiriman</div>
                <div>{{ $order->address }}</div>
                <div class="muted">{{ $order->city }} {{ $order->postal_code }}</div>
                <div class="muted">
                    {{ strtoupper($order->shipping_courier ?: $order->shipping_method) }}
                    @if($order->shipping_service) · {{ $order->shipping_service }} @endif
                    @if($order->shipping_etd) · {{ $order->shipping_etd }} @endif
                </div>
            </div>
        </div>

        {{-- Daftar item pesanan: nama, ukuran, kuantitas, harga satuan, dan subtotal. --}}
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Ukuran</th>
                    <th class="num">Qty</th>
                    <th class="num">Harga</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <b>{{ $item->name }}</b>
                            @if($item->variant_summary)
                                <div class="muted" style="font-size: 11.5px;">{{ $item->variant_summary }}</div>
                            @endif
                        </td>
                        <td>EU {{ $item->size }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">Rp {{ number_format((int) $item->unit_total, 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format((int) $item->unit_total * (int) $item->quantity, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Ringkasan total: subtotal, ongkir, total, DP, terbayar, dan sisa tagihan. --}}
        <div class="totals">
            <div><span class="muted">Subtotal</span><span>Rp {{ number_format((int) $order->subtotal, 0, ',', '.') }}</span></div>
            <div><span class="muted">Pengiriman</span><span>Rp {{ number_format((int) $order->shipping_price, 0, ',', '.') }}</span></div>
            <div class="grand"><span>Total</span><span>Rp {{ number_format((int) $order->total, 0, ',', '.') }}</span></div>
            <div><span class="muted">DP</span><span class="paid">Rp {{ number_format((int) $order->dp_amount, 0, ',', '.') }}</span></div>
            <div><span class="muted">Sudah dibayar</span><span class="paid">Rp {{ number_format($paid, 0, ',', '.') }}</span></div>
            <div><span>Sisa tagihan</span><span class="{{ $remaining > 0 ? 'due' : 'paid' }}">Rp {{ number_format($remaining, 0, ',', '.') }}</span></div>
        </div>

        {{-- Riwayat pembayaran (DP/pelunasan) bila ada. --}}
        @if($order->payments->isNotEmpty())
            <div style="margin-top: 28px;">
                <div class="label">Riwayat pembayaran</div>
                <table>
                    <thead>
                        <tr><th>Jenis</th><th>Status</th><th class="num">Nominal</th><th class="num">Waktu</th></tr>
                    </thead>
                    <tbody>
                        @foreach($order->payments->sortByDesc('id') as $payment)
                            <tr>
                                <td>{{ $paymentType($payment->type) }}</td>
                                <td>{{ $paymentStatus($payment->status) }}</td>
                                <td class="num">Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</td>
                                <td class="num">{{ ($payment->paid_at ?: $payment->created_at)?->translatedFormat('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Catatan tambahan dari pesanan (bila ada). --}}
        @if($order->notes)
            <div class="note"><b>Catatan:</b> {{ $order->notes }}</div>
        @endif

        <div class="note">
            Invoice ini dibuat otomatis oleh sistem SHOESHOP.ID. Pembayaran sah setelah terverifikasi.
            Pertanyaan: hello@shoesshop.id
        </div>
    </main>
</body>
</html>
