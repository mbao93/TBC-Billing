<?php

namespace App\Services;

use App\Notifications\PaymentFailureNotification;
use App\Notifications\PaymentSuccessNotification;
use App\Notifications\RefundProcessedNotification;
use App\Notifications\SubscriptionExpiryNotification;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;

class NotificationService
{
    public function notifyPaymentSuccess(Payment $payment): void
    {
        $user = $payment->user;
        if (!$user || !$user->email) {
            return;
        }

        $user->notify(new PaymentSuccessNotification($payment));
    }

    public function notifyPaymentFailure(Payment $payment): void
    {
        $user = $payment->user;
        if (!$user || !$user->email) {
            return;
        }

        $user->notify(new PaymentFailureNotification($payment));
    }

    public function notifySubscriptionExpiry(Subscription $subscription): void
    {
        $user = $subscription->user;
        if (!$user || !$user->email) {
            return;
        }

        $user->notify(new SubscriptionExpiryNotification($subscription));
    }

    public function notifyRefundConfirmation(Refund $refund): void
    {
        $user = $refund->payment?->user;
        if (!$user || !$user->email) {
            return;
        }

        $user->notify(new RefundProcessedNotification($refund));
    }
}
