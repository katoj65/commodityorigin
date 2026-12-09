<?php

namespace App\Services;

use App\Jobs\SendBuyerRequestMatchEmail;
use App\Models\BuyerRequestNotificationDelivery;
use App\Models\LotRequest;
use Illuminate\Support\Facades\Log;
use Throwable;

class BuyerRequestNotificationService
{
    public function __construct(private readonly BuyerRequestInventoryMatcher $matcher)
    {
    }

    public function queueMatchingSellerNotifications(LotRequest $request): void
    {
        try {
            foreach ($this->matcher->matchingBusinesses($request) as $match) {
                $delivery = BuyerRequestNotificationDelivery::query()->firstOrCreate(
                    [
                        'lot_request_id' => $request->id,
                        'business_profile_id' => $match['business']->id,
                    ],
                    [
                        'recipient' => $match['recipient'],
                        'status' => 'queued',
                    ],
                );

                if ($delivery->wasRecentlyCreated || ($delivery->status === 'queued' && $delivery->attempts === 0)) {
                    SendBuyerRequestMatchEmail::dispatch($delivery->id)->afterCommit();
                }
            }
        } catch (Throwable $exception) {
            // Request publication has already committed. Matching/email errors
            // are logged and retried independently; they never roll it back.
            Log::error('Failed to queue buyer request seller notifications.', [
                'lot_request_id' => $request->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function retryFailedNotifications(LotRequest $request): int
    {
        $queued = 0;

        foreach ($this->matcher->matchingBusinesses($request) as $match) {
            $delivery = BuyerRequestNotificationDelivery::query()
                ->where('lot_request_id', $request->id)
                ->where('business_profile_id', $match['business']->id)
                ->first();

            if (! $delivery || ! in_array($delivery->status, ['failed', 'queued'], true)) {
                continue;
            }

            $delivery->update([
                'recipient' => $match['recipient'],
                'status' => 'queued',
                'last_error' => null,
            ]);

            SendBuyerRequestMatchEmail::dispatch($delivery->id)->afterCommit();
            $queued++;
        }

        return $queued;
    }
}
