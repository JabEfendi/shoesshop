<?php

/**
 * app/Console/Commands/SecurityCheckCommand.php
 * Command `security:check` untuk mengaudit setting keamanan penting
 * sebelum go-live tanpa mengubah konfigurasi apa pun.
 */

namespace App\Console\Commands;

use App\Support\DemoMode;
use Illuminate\Console\Command;

/**
 * Cek cepat postur keamanan sebelum deploy. Tidak mengubah apa pun —
 * hanya melaporkan setting yang berbahaya kalau terbawa ke production.
 */
class SecurityCheckCommand extends Command
{
    protected $signature = 'security:check';

    protected $description = 'Periksa setting keamanan penting sebelum deploy.';

    /**
     * Susun tabel audit setting kritis dan soroti item berbahaya yang
     * masih aktif di production.
     */
    public function handle(): int
    {
        $production = app()->environment('production');

        $rows = [
            ['APP_ENV', (string) config('app.env'), $production ? 'ok' : 'warn'],
            ['APP_DEBUG', config('app.debug') ? 'true' : 'false', config('app.debug') ? 'fail' : 'ok'],
            ['APP_URL', (string) config('app.url'), str_starts_with((string) config('app.url'), 'https://') || ! $production ? 'ok' : 'fail'],
            ['SESSION_SECURE_COOKIE', config('session.secure') ? 'true' : 'false', config('session.secure') || ! $production ? 'ok' : 'fail'],
            ['FORCE_HTTPS', config('security.force_https') ? 'true' : 'false', config('security.force_https') || ! $production ? 'ok' : 'warn'],
            ['PAYMENT_GATEWAY', (string) config('payment.default'), 'ok'],
            ['PAYMENT_DEMO_ENABLED', config('payment.demo_enabled') ? 'true' : 'false', DemoMode::enabled() ? 'fail' : 'ok'],
            ['SHOP_REQUIRE_EMAIL_VERIFICATION', config('shop.require_email_verification') ? 'true' : 'false', config('shop.require_email_verification') ? 'ok' : 'warn'],
            ['MAIL_MAILER', (string) config('mail.default'), config('mail.default') === 'log' && $production ? 'warn' : 'ok'],
            ['TRUSTED_PROXIES', (string) config('security.trusted_proxies'), 'ok'],
            ['MIDTRANS_SERVER_KEY', filled(config('payment.midtrans.server_key')) ? 'terisi' : 'kosong', 'ok'],
        ];

        $this->table(['Setting', 'Nilai', 'Status'], array_map(
            fn (array $row) => [$row[0], $row[1], $this->badge($row[2])],
            $rows,
        ));

        if (DemoMode::enabled()) {
            $this->newLine();
            $this->error('Mode demo pembayaran masih aktif. Set PAYMENT_GATEWAY=midtrans dan PAYMENT_DEMO_ENABLED=false sebelum go-live.');
        }

        if ($production && config('app.debug')) {
            $this->newLine();
            $this->error('APP_DEBUG=true di production membocorkan stack trace dan isi environment. Set APP_DEBUG=false.');
        }

        $this->newLine();
        $this->line('Pengingat: jalankan `php artisan storage:link` di server, dan pastikan `server.php`/`.htaccess` dipakai sebagai router.');

        return self::SUCCESS;
    }

    /**
     * Peta kode status ke label berwarna untuk kolom Status di tabel.
     */
    private function badge(string $status): string
    {
        return match ($status) {
            'fail' => '<error>BAHAYA</error>',
            'warn' => '<comment>cek</comment>',
            default => '<info>ok</info>',
        };
    }
}
