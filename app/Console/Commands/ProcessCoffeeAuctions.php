<?php

namespace App\Console\Commands;

use App\Services\AuctionManagementService;
use Illuminate\Console\Command;

class ProcessCoffeeAuctions extends Command
{
    protected $signature = 'auctions:process';

    protected $description = 'Open and close scheduled Coffee Exchange auctions';

    public function handle(AuctionManagementService $auctions): int
    {
        $auctions->processSchedule();
        $this->info('Auction schedule processed.');
        return self::SUCCESS;
    }
}
