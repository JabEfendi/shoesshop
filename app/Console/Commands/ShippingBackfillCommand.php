<?php

/**
 * app/Console/Commands/ShippingBackfillCommand.php
 * Command `shipping:backfill` untuk mengisi production_stage order lama
 * berdasarkan kolom status lama, dengan dukungan dry-run.
 */

namespace App\Console\Commands;

use App\Enums\ProductionStage;
use App\Models\Order;
use Illuminate\Console\Command;

/**
 * Pemeta ulang status order lama ke tahap produksi baru.
 */
class ShippingBackfillCommand extends Command
{
    protected $signature = 'shipping:backfill
        {--dry-run : Tampilkan rencana tanpa mengubah data}';

    protected $description = 'Isi production_stage untuk order lama berdasarkan kolom status';

    /**
     * Data lama tidak punya production_stage (default "queued"). Command ini
     * memetakan orders.status lama ke tahap produksi yang setara, hanya untuk
     * baris yang belum pernah disentuh ShipmentTracker.
     */
    public function handle(): int
    {
        $statuses = ['production', 'ready_to_ship', 'shipped', 'completed', 'returned'];

        $query = Order::query()
            ->whereNull('production_stage_updated_at')
            ->whereIn('status', $statuses);

        $dryRun = (bool) $this->option('dry-run');
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Tidak ada order lama yang perlu di-backfill.');

            return self::SUCCESS;
        }

        $counts = [];
        $updated = 0;

        $query->chunkById(200, function ($orders) use ($dryRun, &$counts, &$updated) {
            foreach ($orders as $order) {
                $stage = ProductionStage::fromLegacyOrderStatus($order->status);

                $counts[$stage->value] = ($counts[$stage->value] ?? 0) + 1;

                if (! $dryRun) {
                    $order->forceFill([
                        'production_stage' => $stage,
                        'production_stage_updated_at' => now(),
                    ])->save();

                    $updated++;
                }
            }
        });

        foreach ($counts as $stage => $count) {
            $this->line("  {$stage}: {$count}");
        }

        if ($dryRun) {
            $this->warn("Dry run: {$total} order akan di-backfill. Jalankan tanpa --dry-run untuk menerapkan.");
        } else {
            $this->info("Selesai. {$updated} order diperbarui.");
        }

        return self::SUCCESS;
    }
}
