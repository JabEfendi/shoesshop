<?php

/**
 * app/Console/Commands/CheckAssetsCommand.php
 * Command `assets:check` untuk memastikan semua aset 3D wajib tersedia
 * di server sebelum deploy / presentasi.
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Sebagian aset 3D berukuran besar dan sengaja tidak masuk git
 * (lihat .gitignore). Command ini memastikan semuanya sudah ada
 * di server sebelum deploy / presentasi.
 */
class CheckAssetsCommand extends Command
{
    protected $signature = 'assets:check';

    protected $description = 'Periksa aset 3D wajib sebelum deploy.';

    /**
     * Daftar path aset 3D yang wajib ada, relatif terhadap root project.
     */
    private const REQUIRED = [
        'public/3d-assets/leather-boot-optimized.glb',
        'public/3d-assets/chelsea-boot-optimized.glb',
        'public/assets/3d-models/leather-boot-home.glb',
        'public/assets/images/products/chelsea-boots/chelsea boot.glb',
        'public/assets/images/products/derby/derby.glb',
        'public/assets/images/products/derby/derby-smart.glb',
        'public/assets/images/products/docmart/dockmart.glb',
        'public/assets/images/products/loafers/loafer.glb',
        'public/assets/images/products/low derby/low derby.glb',
        'public/assets/images/products/moc toe/moctoe.glb',
        'public/assets/images/products/moc toe oxford/moctoe oxford.glb',
        'public/assets/images/products/monkey boots/monkey boots.glb',
    ];

    /**
     * Periksa tiap aset wajib, tampilkan ukurannya, dan beri peringatan bila
     * manifest build atau aset 3D belum tersedia di server.
     */
    public function handle(): int
    {
        $rows = [];
        $missing = [];

        foreach (self::REQUIRED as $relative) {
            $path = base_path($relative);
            $exists = is_file($path);

            if (! $exists) {
                $missing[] = $relative;
            }

            $rows[] = [
                $relative,
                $exists ? number_format(filesize($path) / 1048576, 1).' MB' : '-',
                $exists ? '<info>OK</info>' : '<error>HILANG</error>',
            ];
        }

        $this->table(['Aset', 'Ukuran', 'Status'], $rows);

        $manifest = public_path('build/manifest.json');

        if (! is_file($manifest)) {
            $this->warn('public/build/manifest.json belum ada. Jalankan `npm run build` sebelum deploy.');
        }

        if ($missing !== []) {
            $this->newLine();
            $this->error(count($missing).' aset wajib belum tersedia di server.');

            if ($this->input->isInteractive()) {
                $this->line('Salin file berikut ke path yang sama di server:');
                foreach ($missing as $relative) {
                    $this->line('  - '.$relative);
                }
            }

            return self::FAILURE;
        }

        $this->info('Semua aset 3D wajib tersedia.');

        return self::SUCCESS;
    }
}
