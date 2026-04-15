<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\PpvPurchase;
use App\Models\Advert;
use App\Models\PricingRule;

class InvoiceReceiptService
{
    /**
     * Generate unique invoice number.
     */
    public function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd');
        $last = Invoice::where('invoice_number', 'like', $prefix . '%')->orderByDesc('id')->first();
        $seq = $last ? (int) substr($last->invoice_number, -5) + 1 : 1;

        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique receipt number.
     */
    public function generateReceiptNumber(): string
    {
        $prefix = 'RCP-' . now()->format('Ymd');
        $last = Receipt::where('receipt_number', 'like', $prefix . '%')->orderByDesc('id')->first();
        $seq = $last ? (int) substr($last->receipt_number, -5) + 1 : 1;

        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create invoice and receipt for a successful payment.
     */
    public function createForPayment(Payment $payment): void
    {
        $payment->load(['user', 'billingProfile']);

        $invoice = Invoice::create([
            'user_id' => $payment->user_id,
            'billing_profile_id' => $payment->billing_profile_id,
            'payment_id' => $payment->id,
            'invoice_number' => $this->generateInvoiceNumber(),
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => 'paid',
            'due_date' => now(),
            'issued_at' => now(),
        ]);

        Receipt::create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'receipt_number' => $this->generateReceiptNumber(),
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'issued_at' => now(),
        ]);

        $typeId = $payment->metadata['subscription_type_id'] ?? null;
        if ($typeId) {
            $this->createOrExtendSubscription($payment, (int) $typeId);
        }

        $this->handlePaymentFulfillment($payment);
    }

    protected function handlePaymentFulfillment(Payment $payment): void
    {
        $metadata = $payment->metadata ?? [];
        $type = $metadata['type'] ?? null;

        if ($type === 'ppv') {
            $this->createPpvPurchase($payment, $metadata);
        }

        if ($type === 'advert') {
            $this->activateAdvert($payment, $metadata);
        }
    }

    protected function createOrExtendSubscription(Payment $payment, int $subscriptionTypeId): void
    {
        $type = SubscriptionType::find($subscriptionTypeId);
        if (!$type || !$type->duration_days) {
            return;
        }

        $start = now();
        $end = now()->addDays($type->duration_days);

        Subscription::create([
            'user_id' => $payment->user_id,
            'billing_profile_id' => $payment->billing_profile_id,
            'subscription_type_id' => $type->id,
            'payment_id' => $payment->id,
            'status' => 'active',
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    protected function createPpvPurchase(Payment $payment, array $metadata): void
    {
        $pricingRuleId = $metadata['pricing_rule_id'] ?? null;
        $durationMinutes = $metadata['duration_minutes'] ?? null;

        if ($pricingRuleId && !$durationMinutes) {
            $rule = PricingRule::find($pricingRuleId);
            $durationMinutes = $rule?->duration_minutes;
        }

        if (!$durationMinutes) {
            return;
        }

        $start = now();
        $end = now()->addMinutes((int) $durationMinutes);

        PpvPurchase::create([
            'user_id' => $payment->user_id,
            'content_category_id' => $metadata['content_category_id'] ?? null,
            'content_id' => $metadata['content_id'] ?? null,
            'payment_id' => $payment->id,
            'access_starts_at' => $start,
            'access_expires_at' => $end,
            'status' => 'active',
        ]);
    }

    protected function activateAdvert(Payment $payment, array $metadata): void
    {
        $advertId = $metadata['advert_id'] ?? null;
        if (!$advertId) {
            return;
        }

        $advert = Advert::find($advertId);
        if (!$advert) {
            return;
        }

        $durationDays = $metadata['duration_days'] ?? null;
        if (!$durationDays && $advert->pricing_rule_id) {
            $rule = PricingRule::find($advert->pricing_rule_id);
            $durationDays = $rule?->duration_days;
        }

        $publishedAt = now();
        $expiresAt = $durationDays ? now()->addDays((int) $durationDays) : null;

        $advert->update([
            'status' => 'active',
            'payment_id' => $payment->id,
            'published_at' => $publishedAt,
            'expires_at' => $expiresAt,
        ]);
    }
}
