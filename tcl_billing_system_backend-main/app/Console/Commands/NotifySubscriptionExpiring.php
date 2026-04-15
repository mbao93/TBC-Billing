<?php

namespace App\Console\Commands;

use App\Events\SubscriptionExpiring;
use App\Models\Subscription;
use Illuminate\Console\Command;

class NotifySubscriptionExpiring extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:notify-expiring {--days= : Days before expiry to notify}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notify users about subscriptions expiring soon';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) ($this->option('days') ?? config('billing.subscription_expiry_reminder_days', 3));
        $targetDate = now()->addDays($days)->toDateString();

        $count = 0;
        Subscription::where('status', 'active')
            ->whereDate('end_date', $targetDate)
            ->chunkById(100, function ($subscriptions) use (&$count) {
                foreach ($subscriptions as $subscription) {
                    event(new SubscriptionExpiring($subscription));
                    $count++;
                }
            });

        $this->info("Dispatched {$count} subscription expiry reminders for date {$targetDate}.");
        return Command::SUCCESS;
    }
}
