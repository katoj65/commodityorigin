<?php

namespace App\Services;

use App\Models\SellerSettlement;
use Illuminate\Support\Facades\DB;

class DemoSettlementService
{
    /** Process settlements whose simulated 24-hour deadline has passed. */
    public function processDue(int $limit = 100): int
    {
        return DB::transaction(function () use ($limit): int {
            $settlements = SellerSettlement::query()
                ->where('is_demo', true)
                ->where('status', 'scheduled')
                ->where('scheduled_at', '<=', now())
                ->orderBy('id')
                ->limit($limit)
                ->lockForUpdate()
                ->get();

            $processed = 0;
            foreach ($settlements as $settlement) {
                $processed += (int) $this->completeOrFail($settlement);
            }

            return $processed;
        }, 3);
    }

    private function completeOrFail(SellerSettlement $settlement): bool
    {
        // Keep the deadline check in the service as a second guard in
        // addition to the due-record query above. Admin actions call this
        // same processing path and cannot force an early completion.
        if ($settlement->status !== 'scheduled'
            || ! $settlement->scheduled_at
            || $settlement->scheduled_at->isAfter(now())) {
            return false;
        }

        $orderStatus = $settlement->order()->lockForUpdate()->value('status');
        if ($orderStatus === 'cancelled') {
            $settlement->forceFill([
                'status' => 'failed',
                'failure_reason' => 'The seller order was cancelled before simulated settlement.',
            ])->save();

            return true;
        }

        $settlement->forceFill([
            'status' => 'completed',
            'settled_at' => now(),
            'failure_reason' => null,
        ])->save();

        return true;
    }
}
