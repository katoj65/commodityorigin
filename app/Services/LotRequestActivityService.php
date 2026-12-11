<?php

namespace App\Services;

use App\Jobs\SendPurchaseWorkflowNotification;
use App\Models\LotRequest;
use App\Models\LotRequestActivity;
use App\Models\LotRequestEventDelivery;
use App\Models\LotRequestQuote;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
            $this->queueNotifications($activity, $request, $actor);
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

        $recipientIds = $recipientIds->reject(fn (int $id): bool => $id === (int) $actor?->id);

        $users = User::query()->whereIn('id', $recipientIds->unique())->get(['id', 'email']);
        foreach ($users as $user) {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $delivery = LotRequestEventDelivery::query()->firstOrCreate(
                ['delivery_key' => hash('sha256', $activity->id.'|'.$user->id.'|email')],
                [
                    'lot_request_activity_id' => $activity->id,
                    'user_id' => $user->id,
                    'delivery_key' => hash('sha256', $activity->id.'|'.$user->id.'|email'),
                    'channel' => 'email',
                    'recipient' => $user->email,
                    'status' => 'queued',
                ],
            );

            if ($delivery->wasRecentlyCreated) {
                SendPurchaseWorkflowNotification::dispatch($delivery->id)->afterCommit();
            }
        }
    }
}
