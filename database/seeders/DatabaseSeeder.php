<?php

/**
 * database/seeders/DatabaseSeeder.php
 * Seeder utama: menjalankan seeder lain sesuai urutan (saat ini: ProductSeeder).
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Entry point pemanggilan semua seeder database.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Memanggil seeder turunan yang mengisi data awal.
     */
    public function run(): void
    {
        $this->call([
            ProductSeeder::class,
        ]);
    }
}
