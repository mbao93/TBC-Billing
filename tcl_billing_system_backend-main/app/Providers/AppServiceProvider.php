<?php

namespace App\Providers;

use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\RefundProcessed;
use App\Events\SubscriptionExpiring;
use App\Listeners\SendPaymentFailureNotification;
use App\Listeners\SendPaymentSuccessNotification;
use App\Listeners\SendRefundNotification;
use App\Listeners\SendSubscriptionExpiryNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(PaymentSucceeded::class, [SendPaymentSuccessNotification::class, 'handle']);
        Event::listen(PaymentFailed::class, [SendPaymentFailureNotification::class, 'handle']);
        Event::listen(SubscriptionExpiring::class, [SendSubscriptionExpiryNotification::class, 'handle']);
        Event::listen(RefundProcessed::class, [SendRefundNotification::class, 'handle']);
    }
}
