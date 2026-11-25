<?php

namespace App\Providers;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\DemoGateway;
use App\Payments\MidtransGateway;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            return config('payment.default') === 'demo'
                ? new DemoGateway()
                : new MidtransGateway();
        });
    }
}
