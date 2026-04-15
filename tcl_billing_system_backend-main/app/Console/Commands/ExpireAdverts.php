<?php

namespace App\Console\Commands;

use App\Models\Advert;
use Illuminate\Console\Command;

class ExpireAdverts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'adverts:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark adverts expired when expires_at is past';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expired = Advert::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Expired {$expired} adverts.");
        return Command::SUCCESS;
    }
}
