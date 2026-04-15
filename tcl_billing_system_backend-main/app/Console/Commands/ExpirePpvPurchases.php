<?php

namespace App\Console\Commands;

use App\Models\PpvPurchase;
use Illuminate\Console\Command;

class ExpirePpvPurchases extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ppv:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark PPV purchases expired when access_expires_at is past';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expired = PpvPurchase::where('status', 'active')
            ->whereNotNull('access_expires_at')
            ->where('access_expires_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Expired {$expired} PPV purchases.");
        return Command::SUCCESS;
    }
}
