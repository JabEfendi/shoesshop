{{-- resources/views/emails/order.blade.php: template email notifikasi pesanan (berbasis tabel, ramah klien email) - heading, ringkasan pesanan, dan tombol CTA. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f3eee1;font-family:Arial,Helvetica,sans-serif;color:#2e2f24;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3eee1;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fffdf9;border:1px solid rgba(46,47,36,.12);border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#2e2f24;padding:20px 24px;color:#f3eee1;">
                            <div style="font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#c8a96a;">SHOESHOP.ID</div>
                            <div style="font-size:20px;font-weight:bold;margin-top:6px;">{{ $heading }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 14px;font-size:14px;line-height:1.65;">Halo {{ $order->recipient_name }},</p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.65;">{{ $messageBody }}</p>
                            {{-- Ringkasan pesanan: nomor pesanan, total, DP, dan status pembayaran. --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-top:1px solid rgba(46,47,36,.1);border-bottom:1px solid rgba(46,47,36,.1);margin-bottom:18px;">
                                <tr>
                                    <td style="padding:8px 0;color:#64634f;">Nomor pesanan</td>
                                    <td style="padding:8px 0;text-align:right;font-family:monospace;">{{ $order->number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#64634f;">Total</td>
                                    <td style="padding:8px 0;text-align:right;font-weight:bold;">Rp {{ number_format((int) $order->total, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#64634f;">DP</td>
                                    <td style="padding:8px 0;text-align:right;">Rp {{ number_format((int) $order->dp_amount, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#64634f;">Status pembayaran</td>
                                    <td style="padding:8px 0;text-align:right;">{{ $order->payment_status }}</td>
                                </tr>
                            </table>
                            {{-- Tombol CTA menuju halaman pesanan (hanya tampil bila actionUrl tersedia). --}}
                            @if ($actionUrl)
                                <p style="margin:0 0 8px;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background:#5b4744;color:#fff;text-decoration:none;padding:11px 18px;border-radius:6px;font-size:13px;">Lihat pesanan</a>
                                </p>
                            @endif
                            <p style="margin:18px 0 0;font-size:12px;line-height:1.6;color:#64634f;">
                                Email ini dikirim otomatis. Jika butuh bantuan, balas email ini atau hubungi admin SHOESHOP.ID.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
