<?php

namespace App\Console\Commands;

use App\Services\DemoSettlementService;
use Illuminate\Console\Command;

class ProcessDemoSettlements extends Command
{
    protected $signature = 'demo-settlements:process';

    protected $description = 'Complete due simulated seller settlements';

    public function handle(DemoSettlementService $settlements): int
    {
        $processed = $settlements->processDue();
        $this->info("Processed {$processed} due demo settlement(s).");

        return self::SUCCESS;
    }
}
