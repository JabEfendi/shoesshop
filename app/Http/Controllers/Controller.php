<?php

/**
 * app/Http/Controllers/Controller.php
 *
 * Controller dasar (abstract) yang diwarisi seluruh controller aplikasi.
 * Menyediakan trait bawaan Laravel untuk otorisasi, dispatch job, dan validasi.
 */

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * Controller dasar aplikasi.
 * Mewarisi controller Laravel dan memasang trait bantu umum.
 */
abstract class Controller extends BaseController
{
    /** Memungkinkan pemanggilan $this->authorize() untuk otorisasi policy. */
    use AuthorizesRequests;
    /** Memungkinkan dispatch job ke antrean lewat $this->dispatch(). */
    use DispatchesJobs;
    /** Memungkinkan pemakaian $this->validate() di dalam controller. */
    use ValidatesRequests;
}
