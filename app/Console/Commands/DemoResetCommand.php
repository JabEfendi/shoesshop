<?php

/**
 * app/Console/Commands/DemoResetCommand.php
 * Command `demo:reset` untuk membersihkan order hasil mode demo beserta
 * pembayaran dan pengirimannya, opsional sekaligus akun uji.
 */

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pembersih data uji/demo agar database demo kembali bersih.
 */
class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset
        {--force : Hapus tanpa konfirmasi}
        {--users : Hapus juga akun uji demo/uji/retry yang sudah tidak punya order}';

    protected $description = 'Hapus order hasil mode demo dan data uji terkait.';

    /**
     * Cari order demo, minta konfirmasi (kecuali --force), hapus dalam satu
     * transaksi, lalu opsional bersihkan akun uji tanpa order.
     */
    public function handle(): int
    {
        $orders = Order::query()
            ->where('payment_provider', 'demo')
            ->orWhereHas('payments', fn ($query) => $query->where('provider', 'demo'));

        $count = (clone $orders)->count();

        if ($count === 0) {
            $this->info('Tidak ada order demo yang perlu dihapus.');

            return self::SUCCESS;
        }

        $this->line("Ditemukan {$count} order demo.");

        if (! $this->option('force') && ! $this->confirm('Hapus semua order demo beserta pembayaran dan pengirimannya?', false)) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($orders) {
            $orders->delete();
        });

        $this->info("{$count} order demo dihapus.");

        if ($this->option('users')) {
            $users = User::query()
                ->where(function ($query) {
                    $query->where('email', 'like', 'demo%@example.test')
                        ->orWhere('email', 'like', 'uji%@example.test')
                        ->orWhere('email', 'like', 'retry%@example.test')
                        ->orWhere('email', 'like', 'e2e-%@example.test');
                })
                ->doesntHave('orders')
                ->delete();

            $this->info("{$users} akun uji dihapus.");
        }

        return self::SUCCESS;
    }
}
