{{-- resources/views/payments/demo.blade.php: halaman simulasi pembayaran (mode demo) - meniru Midtrans Snap dengan nomor VA/QRIS palsu dan tombol simulasi berhasil/gagal. --}}
@php
    $isVa = $order->payment_method === 'virtual-account';
    $seed = $payment->external_id ?: $order->number;
    $digits = preg_replace('/\D/', '', hash('sha256', $seed));
    $isPending = $payment->status === 'pending';

    $vaBanks = [
        ['code' => 'BCA', 'name' => 'BCA', 'prefix' => '8808', 'color' => '#0060af'],
        ['code' => 'BNI', 'name' => 'BNI', 'prefix' => '8810', 'color' => '#f15a23'],
        ['code' => 'BRI', 'name' => 'BRI', 'prefix' => '8888', 'color' => '#003d99'],
        ['code' => 'MANDIRI', 'name' => 'Mandiri', 'prefix' => '8900', 'color' => '#003d79'],
    ];

    foreach ($vaBanks as &$bank) {
        $bankDigits = preg_replace('/\D/', '', hash('sha256', $seed . '-' . $bank['code']));
        $chunk = str_pad(substr($bankDigits . '0123456789', 0, 10), 10, '0', STR_PAD_LEFT);
        $bank['raw'] = $bank['prefix'] . $chunk;
        $bank['display'] = trim(chunk_split($bank['raw'], 4, ' '));
    }
    unset($bank);

    // Matriks QR demo deterministik: pola finder + timing + data acak dari hash.
    $qrSize = 33;
    $finderOrigins = [[0, 0], [$qrSize - 7, 0], [0, $qrSize - 7]];
    $hashBytes = hash('sha256', $seed, true);
    $hashLength = strlen($hashBytes);
    $bit = 0;
    $qrCells = [];

    for ($y = 0; $y < $qrSize; $y++) {
        for ($x = 0; $x < $qrSize; $x++) {
            $dark = false;
            $taken = false;

            foreach ($finderOrigins as [$fx, $fy]) {
                $dx = $x - $fx;
                $dy = $y - $fy;

                if ($dx >= -1 && $dx <= 7 && $dy >= -1 && $dy <= 7) {
                    $taken = true;

                    if ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6) {
                        $border = $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6;
                        $core = $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4;
                        $dark = $border || $core;
                    }

                    break;
                }
            }

            if (! $taken) {
                if ($y === 6) {
                    $dark = $x % 2 === 0;
                } elseif ($x === 6) {
                    $dark = $y % 2 === 0;
                } else {
                    $byte = ord($hashBytes[$bit >> 3]);
                    $dark = ((($byte >> (7 - ($bit & 7))) & 1) === 1);
                    $bit = ($bit + 1) % ($hashLength * 8);
                }
            }

            if ($dark) {
                $qrCells[] = [$x, $y];
            }
        }
    }

    $qrSvg = '<svg class="qr-svg" viewBox="0 0 ' . $qrSize . ' ' . $qrSize . '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Kode QRIS demo untuk ' . e($order->number) . '">';
    foreach ($qrCells as [$x, $y]) {
        $qrSvg .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" />';
    }
    $qrSvg .= '</svg>';

    $merchantId = 'ID' . strtoupper(substr($digits . '0123456789012345', 0, 14));
    $expiresLabel = $payment->expires_at
        ? $payment->expires_at->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
        : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Demo Pembayaran | SHOESHOP.ID</title>
    <style>
        :root {
            --paper: #f3eee1;
            --surface: #fbf8f0;
            --ink: #2e2f24;
            --body: #3a302a;
            --muted: #64634f;
            --leather: #5b4744;
            --brass: #e3b552;
            --moss: #4c6338;
            --danger: #b7410e;
            --line: rgba(46, 47, 36, .16);
            --radius: 16px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--paper);
            color: var(--body);
            font-family: Inter, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; }

        .shell {
            width: min(100% - 32px, 960px);
            margin: 0 auto;
            padding: 32px 0 64px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 0 24px;
        }

        .wordmark {
            color: var(--ink);
            font-size: 18px;
            font-weight: 600;
            letter-spacing: -.04em;
            text-decoration: none;
        }

        .wordmark span { color: var(--leather); }

        .demo-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid rgba(138, 106, 31, .35);
            border-radius: 999px;
            background: #f7efd9;
            color: #7a5f22;
            font-size: 12px;
            font-weight: 600;
        }

        .demo-pill::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--brass);
        }

        .notice {
            margin: 0 0 24px;
            padding: 16px;
            border: 1px solid rgba(138, 106, 31, .28);
            border-radius: var(--radius);
            background: #f7efd9;
            color: #5f4a1a;
            font-size: 14px;
            line-height: 1.6;
        }

        .notice strong { color: #44350f; }

        .card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background: var(--surface);
            box-shadow: 0 24px 60px -36px rgba(46, 47, 36, .45);
        }

        .card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding: 24px;
            background: var(--ink);
            color: #fff;
        }

        .eyebrow {
            margin: 0 0 8px;
            color: var(--brass);
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 11px;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            font-size: clamp(24px, 4vw, 36px);
            line-height: 1.1;
            font-weight: 600;
            letter-spacing: -.04em;
        }

        .order-number {
            margin: 10px 0 0;
            color: rgba(255, 255, 255, .62);
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 12px;
        }

        .amount {
            flex: none;
            text-align: right;
        }

        .amount span {
            display: block;
            color: rgba(255, 255, 255, .55);
            font-size: 11px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .amount strong {
            display: block;
            margin-top: 4px;
            color: var(--brass);
            font-size: clamp(24px, 4vw, 34px);
            line-height: 1.1;
            font-weight: 600;
            letter-spacing: -.03em;
        }

        .card-body {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(260px, .75fr);
            gap: 32px;
            padding: 32px;
        }

        .section-title {
            margin: 0 0 16px;
            color: var(--muted);
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 11px;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .method {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
        }

        .method-name {
            margin: 0;
            color: var(--ink);
            font-size: 18px;
            font-weight: 600;
        }

        .method-note {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .method-mark {
            display: grid;
            place-items: center;
            width: 56px;
            height: 56px;
            flex: none;
            border-radius: 12px;
            background: var(--ink);
            color: var(--brass);
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 12px;
            font-weight: 600;
        }

        .paybox {
            margin-top: 16px;
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
        }

        .qris-grid {
            display: grid;
            grid-template-columns: 200px minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .qr-frame {
            position: relative;
            display: grid;
            place-items: center;
            padding: 14px;
            border: 1px solid rgba(46, 47, 36, .16);
            border-radius: 12px;
            background: #fff;
        }

        .qr-svg {
            display: block;
            width: 100%;
            height: auto;
            fill: #191913;
            shape-rendering: crispEdges;
        }

        .qr-brand {
            display: inline-block;
            margin-top: 8px;
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .22em;
            color: var(--ink);
        }

        .pay-hint {
            margin: 0 0 14px;
            font-size: 13px;
            line-height: 1.6;
            color: var(--muted);
        }

        .kv {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px dashed rgba(46, 47, 36, .14);
            font-size: 13px;
        }

        .kv:last-child { border-bottom: 0; }
        .kv span { color: var(--muted); }
        .kv strong {
            color: var(--ink);
            font-weight: 600;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .va-list {
            display: grid;
            gap: 10px;
        }

        .va-row {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
        }

        .bank-badge {
            display: grid;
            place-items: center;
            width: 52px;
            height: 38px;
            flex: none;
            border-radius: 8px;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
        }

        .va-meta { min-width: 0; flex: 1; }
        .va-label {
            margin: 0;
            color: var(--muted);
            font-size: 11px;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .va-number {
            margin: 2px 0 0;
            color: var(--ink);
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: .06em;
            overflow-wrap: anywhere;
        }

        .copy-btn {
            flex: none;
            padding: 8px 14px;
            border: 1px solid rgba(46, 47, 36, .22);
            border-radius: 999px;
            background: #faf8f4;
            color: var(--ink);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color .16s ease-out, transform .16s ease-out;
        }

        .copy-btn:hover { background: #f0e8d9; }
        .copy-btn:active { transform: scale(.97); }
        .copy-btn.is-copied { background: rgba(76, 99, 56, .14); border-color: rgba(76, 99, 56, .4); color: var(--moss); }

        .countdown {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            padding: 10px 14px;
            border: 1px dashed rgba(138, 106, 31, .4);
            border-radius: 10px;
            background: #fdf7e8;
            color: #6d5520;
            font-size: 12.5px;
        }

        .countdown strong {
            font-family: "JetBrains Mono", ui-monospace, monospace;
            font-size: 13px;
            letter-spacing: .05em;
        }

        .steps {
            margin: 14px 0 0;
            padding-left: 18px;
            color: var(--muted);
            font-size: 12.5px;
            line-height: 1.8;
        }

        .summary {
            margin-top: 24px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 16px;
            border-bottom: 1px solid rgba(46, 47, 36, .08);
            font-size: 14px;
        }

        .row:last-child { border-bottom: 0; }
        .row span { color: var(--muted); }
        .row strong { text-align: right; color: var(--ink); font-weight: 600; }

        .actions { display: grid; gap: 12px; }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 10px 16px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: transform .2s cubic-bezier(.22, 1, .36, 1), background-color .2s;
        }

        .button:hover { transform: scale(1.02); }
        .button:active { transform: translateY(1px) scale(.99); }
        .button:focus-visible { outline: 3px solid rgba(227, 181, 82, .6); outline-offset: 3px; }
        .button:disabled { cursor: not-allowed; opacity: .55; transform: none; }

        .button-primary { background: var(--ink); color: #fff; }
        .button-primary:hover { background: #414232; }
        .button-secondary { background: transparent; color: var(--ink); border-color: var(--line); }
        .button-secondary:hover { background: #f2eadb; }
        .button-danger { background: transparent; color: var(--danger); border-color: rgba(183, 65, 14, .3); }
        .button-danger:hover { background: #fdece6; }

        .fineprint {
            margin: 12px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .result {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
        }

        .result-icon {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            flex: none;
            border-radius: 50%;
            background: rgba(76, 99, 56, .12);
            color: var(--moss);
            font-size: 20px;
            font-weight: 700;
        }

        .result.is-error .result-icon { background: #fdece6; color: var(--danger); }
        .result h2 { margin: 0; color: var(--ink); font-size: 18px; font-weight: 600; }
        .result p { margin: 6px 0 0; color: var(--muted); font-size: 13px; line-height: 1.6; }

        .alert {
            margin-bottom: 16px;
            padding: 12px 16px;
            border: 1px solid rgba(183, 65, 14, .3);
            border-radius: 10px;
            background: #fdece6;
            color: #7e2e0d;
            font-size: 13px;
        }

        .footer {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            padding-top: 24px;
            color: var(--muted);
            font-size: 12px;
        }

        .footer a { text-decoration: underline; text-underline-offset: 3px; }

        @media (max-width: 760px) {
            .card-head { flex-direction: column; }
            .amount { text-align: left; }
            .card-body { grid-template-columns: 1fr; padding: 24px; gap: 24px; }
            .qris-grid { grid-template-columns: 1fr; }
            .qr-frame { max-width: 220px; }
            .topbar { align-items: flex-start; flex-direction: column; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <header class="topbar">
            <a class="wordmark" href="{{ route('sketch.home') }}">SHOE<span>SHOP</span>.ID</a>
            <span class="demo-pill">Mode demo presentasi</span>
        </header>

        {{-- Peringatan bahwa ini bukan transaksi nyata (hanya untuk presentasi). --}}
        <div class="notice">
            <strong>Ini bukan transaksi nyata.</strong>
            Halaman ini menggantikan Midtrans Snap untuk keperluan presentasi. Nomor VA dan kode QRIS di bawah hanya simulasi — tidak ada uang yang berpindah dan tidak ada data yang dikirim ke Midtrans.
        </div>

        @if (session('demo_error'))
            <div class="alert">{{ session('demo_error') }}</div>
        @endif

        <section class="card">
            <header class="card-head">
                <div>
                    <p class="eyebrow">Pembayaran {{ $payment->type === 'dp' ? 'DP' : 'pelunasan' }}</p>
                    <h1>{{ $payment->type === 'dp' ? 'Mulai produksi sepatumu' : 'Selesaikan pelunasan' }}</h1>
                    <p class="order-number">{{ $order->number }}</p>
                </div>
                <div class="amount">
                    <span>Nominal</span>
                    <strong>Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</strong>
                </div>
            </header>

            <div class="card-body">
                <div>
                    <h2 class="section-title">Metode pembayaran</h2>
                    <div class="method">
                        <div>
                            <p class="method-name">{{ $isVa ? 'Virtual Account' : 'QRIS' }}</p>
                            <p class="method-note">
                                {{ $isVa
                                    ? 'Transfer ke nomor Virtual Account di bawah ini. Nomor dibuat khusus untuk pesananmu.'
                                    : 'Scan kode QR dengan aplikasi e-wallet atau mobile banking yang mendukung QRIS.' }}
                            </p>
                        </div>
                        <div class="method-mark">{{ $isVa ? 'VA' : 'QR' }}</div>
                    </div>

                    @if ($isPending)
                        {{-- Pembayaran Virtual Account: daftar nomor VA per bank + tombol salin. --}}
                        @if ($isVa)
                            <div class="paybox">
                                <h2 class="section-title">Nomor Virtual Account</h2>
                                <div class="va-list">
                                    @foreach ($vaBanks as $bank)
                                        <div class="va-row">
                                            <span class="bank-badge" style="background: {{ $bank['color'] }}">{{ $bank['name'] }}</span>
                                            <div class="va-meta">
                                                <p class="va-label">{{ $bank['code'] }} Virtual Account</p>
                                                <p class="va-number">{{ $bank['display'] }}</p>
                                            </div>
                                            <button type="button" class="copy-btn" data-copy="{{ $bank['raw'] }}">Salin</button>
                                        </div>
                                    @endforeach
                                </div>
                                <ol class="steps">
                                    <li>Pilih salah satu bank, lalu buka aplikasi mobile banking-nya.</li>
                                    <li>Masuk ke menu Transfer &rarr; Virtual Account.</li>
                                    <li>Masukkan nomor VA di atas dan pastikan nominalnya <strong>Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</strong>.</li>
                                    <li>Simulasikan pembayaran dengan tombol di samping untuk melanjutkan alur.</li>
                                </ol>
                            </div>
                        {{-- Pembayaran QRIS: kode QR simulasi + detail merchant & nominal. --}}
                        @else
                            <div class="paybox">
                                <h2 class="section-title">Pindai QRIS</h2>
                                <div class="qris-grid">
                                    <div>
                                        <div class="qr-frame">
                                            {!! $qrSvg !!}
                                        </div>
                                        <div style="text-align:center"><span class="qr-brand">QRIS</span></div>
                                    </div>
                                    <div>
                                        <p class="pay-hint">Buka aplikasi e-wallet atau m-banking, lalu pindai kode QR di samping. Nominal sudah terisi otomatis.</p>
                                        <div class="kv"><span>Merchant</span><strong>SHOESHOP.ID</strong></div>
                                        <div class="kv"><span>NMID</span><strong>{{ $merchantId }}</strong></div>
                                        <div class="kv"><span>Nominal</span><strong>Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}</strong></div>
                                        <div class="kv"><span>Penerima</span><strong>SHOESHOP.ID</strong></div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="countdown">
                            <span>Selesaikan pembayaran sebelum</span>
                            <strong data-countdown data-deadline="{{ $payment->expires_at?->toIso8601String() }}">{{ $expiresLabel ?? '—' }}</strong>
                        </div>
                    @endif

                    <h2 class="section-title" style="margin-top: 24px;">Ringkasan</h2>
                    <div class="summary">
                        <div class="row"><span>Penerima</span><strong>{{ $order->recipient_name }}</strong></div>
                        <div class="row"><span>Total pesanan</span><strong>Rp {{ number_format((int) $order->total, 0, ',', '.') }}</strong></div>
                        <div class="row"><span>DP</span><strong>Rp {{ number_format((int) $order->dp_amount, 0, ',', '.') }}</strong></div>
                        <div class="row">
                            <span>Status pembayaran</span>
                            <strong>
                                {{ $payment->status === 'paid' ? 'Berhasil' : ($payment->status === 'failed' ? 'Gagal' : ($payment->status === 'expired' ? 'Kedaluwarsa' : 'Menunggu')) }}
                            </strong>
                        </div>
                    </div>
                </div>

                <div>
                    @if ($payment->status === 'paid')
                        <div class="result">
                            <div class="result-icon" aria-hidden="true">&#10003;</div>
                            <div>
                                <h2>{{ $payment->type === 'dp' ? 'DP berhasil diterima' : 'Pesanan sudah lunas' }}</h2>
                                <p>
                                    {{ $payment->type === 'dp'
                                        ? 'Produksi akan dimulai. Buka dashboard order untuk melihat timeline dan tombol simulasi tahap berikutnya.'
                                        : 'Pembayaran pelunasan sudah tercatat. Buka dashboard order untuk melihat status pengiriman.' }}
                                </p>
                            </div>
                        </div>
                        <div class="actions" style="margin-top: 16px;">
                            <a class="button button-primary" href="{{ route('sketch.orders') }}">Buka dashboard order</a>
                        </div>
                    @elseif (in_array($payment->status, ['failed', 'expired'], true))
                        <div class="result is-error">
                            <div class="result-icon" aria-hidden="true">!</div>
                            <div>
                                <h2>Pembayaran demo tidak berhasil</h2>
                                <p>Buat pembayaran baru dari dashboard order, lalu jalankan simulasi lagi.</p>
                            </div>
                        </div>
                        <div class="actions" style="margin-top: 16px;">
                            <a class="button button-primary" href="{{ route('sketch.orders') }}">Kembali ke dashboard order</a>
                        </div>
                        {{-- Simulasi pembayaran: tombol untuk menandai pembayaran berhasil atau gagal. --}}
                    @else
                        <h2 class="section-title">Simulasi pembayaran</h2>
                        <div class="actions">
                            <form method="POST" action="{{ route('demo.payments.pay', $payment) }}">
                                @csrf
                                <button class="button button-primary" type="submit" style="width: 100%;">Simulasikan pembayaran berhasil</button>
                            </form>
                            <form method="POST" action="{{ route('demo.payments.fail', $payment) }}">
                                @csrf
                                <button class="button button-danger" type="submit" style="width: 100%;">Simulasikan pembayaran gagal</button>
                            </form>
                            <a class="button button-secondary" href="{{ route('sketch.orders') }}">Kembali ke dashboard order</a>
                        </div>
                        <p class="fineprint">
                            Setelah pembayaran berhasil, status order berubah otomatis. Gunakan tombol simulasi di dashboard order untuk memperlihatkan tahap produksi sampai paket diterima.
                        </p>
                    @endif
                </div>
            </div>
        </section>

        <footer class="footer">
            <span>SHOESHOP.ID demo presentasi</span>
            <span><a href="{{ route('sketch.orders') }}">Dashboard order</a> &middot; <a href="{{ route('sketch.home') }}">Kembali ke toko</a></span>
        </footer>
    </main>

    {{-- Script klien: salin nomor VA ke clipboard dan hitung mundur kedaluwarsa. --}}
    <script>
        (function () {
            document.querySelectorAll('[data-copy]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var value = button.getAttribute('data-copy') || '';
                    var done = function () {
                        var original = button.textContent;
                        button.textContent = 'Tersalin';
                        button.classList.add('is-copied');
                        window.setTimeout(function () {
                            button.textContent = original;
                            button.classList.remove('is-copied');
                        }, 1600);
                    };

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(value).then(done).catch(function () {
                            window.prompt('Salin nomor ini:', value);
                        });
                        return;
                    }

                    window.prompt('Salin nomor ini:', value);
                });
            });

            var countdown = document.querySelector('[data-countdown]');
            if (!countdown) return;

            var deadline = new Date(countdown.getAttribute('data-deadline') || '').getTime();
            if (Number.isNaN(deadline)) return;

            var fallback = countdown.textContent;
            var tick = function () {
                var remaining = deadline - Date.now();
                if (remaining <= 0) {
                    countdown.textContent = 'Kedaluwarsa';
                    return false;
                }
                var hours = Math.floor(remaining / 3600000);
                var minutes = Math.floor((remaining % 3600000) / 60000);
                var seconds = Math.floor((remaining % 60000) / 1000);
                countdown.textContent = (hours > 0 ? hours + ' jam ' : '') + minutes + ' menit ' + seconds + ' detik';
                return true;
            };

            if (tick()) {
                var timer = window.setInterval(function () {
                    if (!tick()) window.clearInterval(timer);
                }, 1000);
            } else {
                countdown.textContent = fallback;
            }
        })();
    </script>
</body>
</html>
