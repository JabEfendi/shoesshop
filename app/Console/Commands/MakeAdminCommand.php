<?php

/**
 * app/Console/Commands/MakeAdminCommand.php
 * Command `admin:make` untuk memberi atau mencabut akses panel admin
 * pada sebuah akun berdasarkan email.
 */

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Pengelola flag is_admin user lewat CLI.
 */
class MakeAdminCommand extends Command
{
    protected $signature = 'admin:make
        {email : Email user yang dijadikan admin}
        {--revoke : Cabut akses admin}';

    protected $description = 'Berikan / cabut akses panel admin untuk sebuah akun';

    /**
     * Cari user berdasarkan email lalu set flag admin sesuai opsi --revoke.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('User dengan email tersebut tidak ditemukan. Daftar dulu lewat /register.');

            return self::FAILURE;
        }

        $grant = ! $this->option('revoke');

        $user->forceFill(['is_admin' => $grant])->save();

        $this->info($grant
            ? "{$user->email} sekarang admin. Buka /admin/orders."
            : "Akses admin {$user->email} dicabut.");

        return self::SUCCESS;
    }
}
