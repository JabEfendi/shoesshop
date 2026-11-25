<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderNumberGenerator
{
    /**
     * Nomor invoice berurutan per hari. Counter dikunci supaya checkout
     * bersamaan tidak menghasilkan nomor yang sama.
     */
    public static function next(?Carbon $date = null): string
    {
        $date ??= now();
        $day = $date->toDateString();

        return DB::transaction(function () use ($date, $day) {
            $now = now();

            DB::table('order_counters')->insertOrIgnore([
                'date' => $day,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $counter = DB::table('order_counters')
                ->where('date', $day)
                ->lockForUpdate()
                ->first();

            $next = (int) ($counter->last_number ?? 0) + 1;

            DB::table('order_counters')
                ->where('date', $day)
                ->update(['last_number' => $next, 'updated_at' => $now]);

            return 'INV/'.$date->format('Ymd').'/'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });
    }
}
