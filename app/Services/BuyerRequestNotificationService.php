<?php

namespace App\Services;

use App\Jobs\SendBuyerRequestMatchEmail;
use App\Jobs\CreatePurchaseWorkflowNotification;
use App\Models\BuyerRequestNotificationDelivery;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestEventDelivery;
use App\Models\Market;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class BuyerRequestNotificationService
{
    public function __construct(
        private readonly BuyerRequestInventoryMatcher $matcher,
    ) {}

    public function queueMatchingSellerNotifications(LotRequest $request): void
    {
        if ($request->market_id) {
            $activity = LotRequestActivity::query()
                ->where('lot_request_id', $request->id)
                ->where('event_type', 'request_published')
                ->orderByDesc('id')
                ->first();
            $sellerId = (int) Market::query()->whereKey($request->market_id)->value('user_id');
            if ($activity && $sellerId > 0 && $sellerId !== (int) ($request->user_id ?? $request->created_by_user_id)) {
                $this->queueInAppPublicationDelivery($activity, $sellerId);
            }

            return;
        }

        try {
            $matches = $this->matcher->matchingBusinesses($request);
            $sellerIds = $matches->flatMap(fn (array $match): array => $match['seller_user_ids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->reject(fn (int $id): bool => $id === (int) ($request->user_id ?? $request->created_by_user_id));
            $sellerIds = User::query()->whereIn('id', $sellerIds)->pluck('id')->map(fn ($id): int => (int) $id);
            $activity = LotRequestActivity::query()
                ->where('lot_request_id', $request->id)
                ->where('event_type', 'request_published')
                ->orderByDesc('id')
                ->first();

            foreach ($matches as $match) {
                foreach (array_unique($match['seller_user_ids'] ?? []) as $sellerUserId) {
                    $sellerUserId = (int) $sellerUserId;
                    if ($activity && $sellerIds->contains($sellerUserId)) {
                        $this->queueInAppPublicationDelivery($activity, $sellerUserId);
                    }
                }

                if (! $match['recipient']) {
                    continue;
                }

                try {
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
                } catch (Throwable $exception) {
                    Log::error('Failed to queue buyer request match email.', [
                        'lot_request_id' => $request->id,
                        'business_profile_id' => $match['business']->id,
                        'exception' => $exception->getMessage(),
                    ]);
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

    private function queueInAppPublicationDelivery(LotRequestActivity $activity, int $sellerUserId): void
    {
        try {
            $delivery = LotRequestEventDelivery::query()->firstOrCreate(
                ['delivery_key' => hash('sha256', $activity->id.'|'.$sellerUserId.'|in_app')],
                [
                    'lot_request_activity_id' => $activity->id,
                    'user_id' => $sellerUserId,
                    'channel' => 'in_app',
                    'status' => 'queued',
                ],
            );

            if ($delivery->wasRecentlyCreated || ($delivery->status === 'queued' && $delivery->attempts === 0)) {
                CreatePurchaseWorkflowNotification::dispatch($delivery->id)->afterCommit();
            }
        } catch (Throwable $exception) {
            Log::error('Failed to queue in-app buyer request notification.', [
                'lot_request_activity_id' => $activity->id,
                'user_id' => $sellerUserId,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

}
