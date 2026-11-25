<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdminCommand extends Command
{
    protected $signature = 'admin:make
        {email : Email user yang dijadikan admin}
        {--revoke : Cabut akses admin}';

    protected $description = 'Berikan / cabut akses panel admin untuk sebuah akun';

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
