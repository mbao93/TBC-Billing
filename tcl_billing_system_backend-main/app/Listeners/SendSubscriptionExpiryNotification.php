<?php

namespace App\Listeners;

use App\Events\SubscriptionExpiring;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendSubscriptionExpiryNotification implements ShouldQueue
{
    use InteractsWithQueue;
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(SubscriptionExpiring $event): void
    {
        app(NotificationService::class)->notifySubscriptionExpiry($event->subscription);
    }
}
