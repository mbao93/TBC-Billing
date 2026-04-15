<?php

namespace App\Listeners;

use App\Events\RefundProcessed;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendRefundNotification implements ShouldQueue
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
    public function handle(RefundProcessed $event): void
    {
        app(NotificationService::class)->notifyRefundConfirmation($event->refund);
    }
}
