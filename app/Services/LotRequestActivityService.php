<?php

namespace App\Services;

use App\Jobs\SendPurchaseWorkflowNotification;
use App\Jobs\CreatePurchaseWorkflowNotification;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestEventDelivery;
use App\Models\LotRequestQuote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LotRequestActivityService
{
    public function record(
        LotRequest $request,
        ?User $actor,
        string $type,
        ?string $message = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?LotRequestQuote $quote = null,
        array $data = [],
        ?string $eventKey = null,
    ): LotRequestActivity {
        $attributes = [
            'lot_request_id' => $request->id,
            'lot_request_quote_id' => $quote?->id,
            'actor_user_id' => $actor?->id,
            'event_type' => $type,
            'event_key' => $eventKey,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'message' => $message,
            'event_data' => $data ?: null,
        ];
        $activity = DB::transaction(function () use ($eventKey, $attributes): LotRequestActivity {
            if ($eventKey) {
                return LotRequestActivity::query()->firstOrCreate(['event_key' => $eventKey], $attributes);
            }
            return LotRequestActivity::query()->create($attributes);
        });

        if ($activity->wasRecentlyCreated) {
            try {
                $this->queueNotifications($activity, $request, $actor);
            } catch (Throwable $exception) {
                // The business action and activity record have committed.
                // Notification delivery must never make either appear rolled back.
                Log::error('Failed to queue purchase workflow notifications.', [
                    'lot_request_activity_id' => $activity->id,
                    'lot_request_id' => $request->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $activity;
    }

    private function queueNotifications(
        LotRequestActivity $activity,
        LotRequest $request,
        ?User $actor,
    ): void {
        $isTargetedReviewRequest = $activity->event_type === 'due_diligence_information_requested';
        $isBuyerQuotationNotice = in_array($activity->event_type, ['quotation_submitted', 'quotation_revised'], true);
        if ($isTargetedReviewRequest && data_get($activity->event_data, 'party_role') === 'buyer') {
            $recipientIds = collect([$request->user_id ?? $request->created_by_user_id]);
        } elseif ($isTargetedReviewRequest) {
            $recipientIds = collect([$activity->quote?->seller_user_id ?? $activity->quote?->submitted_by_user_id ?? $activity->quote?->created_by_user_id]);
        } elseif ($isBuyerQuotationNotice) {
            $recipientIds = collect([$request->user_id ?? $request->created_by_user_id]);
        } elseif ($activity->event_type === 'agreement_fully_signed') {
            // Both participants are explicitly notified after the second signature.
            $recipientIds = collect([
                $request->user_id ?? $request->created_by_user_id,
                $activity->quote?->seller_user_id ?? $activity->quote?->submitted_by_user_id ?? $activity->quote?->created_by_user_id,
            ]);
        } elseif ($activity->lot_request_quote_id) {
            $recipientIds = collect([$request->user_id ?? $request->created_by_user_id,
                $activity->quote?->seller_user_id ?? $activity->quote?->submitted_by_user_id ?? $activity->quote?->created_by_user_id,
            ]);
        } else {
            $recipientIds = collect([$request->user_id ?? $request->created_by_user_id])
                ->merge($request->participations()->whereIn('status', ['interested', 'quoted'])->pluck('seller_user_id'))
                ->merge($request->quotes()->get(['seller_user_id', 'submitted_by_user_id', 'created_by_user_id'])
                    ->map(fn (LotRequestQuote $quote) => $quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id));
        }
        $recipientIds = $recipientIds
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique();

        if ($activity->event_type !== 'agreement_fully_signed') {
            $recipientIds = $recipientIds->reject(fn (int $id): bool => $id === (int) $actor?->id);
        }

        $users = User::query()->whereIn('id', $recipientIds->unique())->get(['id', 'email']);
        foreach ($users as $user) {
            $inAppDelivery = LotRequestEventDelivery::query()->firstOrCreate(
                ['delivery_key' => hash('sha256', $activity->id.'|'.$user->id.'|in_app')],
                [
                    'lot_request_activity_id' => $activity->id,
                    'user_id' => $user->id,
                    'channel' => 'in_app',
                    'status' => 'queued',
                ],
            );

            if ($inAppDelivery->wasRecentlyCreated || ($inAppDelivery->status === 'queued' && $inAppDelivery->attempts === 0)) {
                CreatePurchaseWorkflowNotification::dispatch($inAppDelivery->id)->afterCommit();
            }

            if (filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                $emailDelivery = LotRequestEventDelivery::query()->firstOrCreate(
                    ['delivery_key' => hash('sha256', $activity->id.'|'.$user->id.'|email')],
                    [
                        'lot_request_activity_id' => $activity->id,
                        'user_id' => $user->id,
                        'channel' => 'email',
                        'recipient' => $user->email,
                        'status' => 'queued',
                    ],
                );

                if ($emailDelivery->wasRecentlyCreated || ($emailDelivery->status === 'queued' && $emailDelivery->attempts === 0)) {
                    SendPurchaseWorkflowNotification::dispatch($emailDelivery->id)->afterCommit();
                }
            }
        }
    }
}
