<?php

namespace App\Services;

use App\Jobs\SendPurchaseWorkflowNotification;
use App\Models\BusinessProfile;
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
        ?BusinessProfile $business = null,
        ?LotRequestQuote $quote = null,
        array $data = [],
        ?string $eventKey = null,
    ): LotRequestActivity {
        $attributes = [
            'lot_request_id' => $request->id,
            'lot_request_quote_id' => $quote?->id,
            'business_profile_id' => $business?->id,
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
            $this->queueNotifications($activity, $request, $actor, $business);
        }

        return $activity;
    }

    private function queueNotifications(
        LotRequestActivity $activity,
        LotRequest $request,
        ?User $actor,
        ?BusinessProfile $business,
    ): void {
        $recipientsForBusiness = static fn (?BusinessProfile $profile): array => $profile
            ? [$profile->user_id, ...$profile->members()->where('status', 'active')->pluck('user_id')->all()]
            : [];
        $isTargetedReviewRequest = $activity->event_type === 'due_diligence_information_requested';
        if ($isTargetedReviewRequest && data_get($activity->event_data, 'party_role') === 'buyer') {
            $recipientIds = collect([$request->user_id])->merge($recipientsForBusiness($request->businessProfile));
        } elseif ($isTargetedReviewRequest) {
            $recipientIds = collect($recipientsForBusiness($business));
        } elseif ($activity->lot_request_quote_id) {
            $targetBusiness = $business ?: $activity->quote?->businessProfile;
            $recipientIds = collect([$request->user_id])->merge($recipientsForBusiness($targetBusiness));
        } elseif ($business && $actor && ! $actor->isAdmin()) {
            $recipientIds = collect([$request->user_id])->merge($recipientsForBusiness($business));
        } else {
            $recipientIds = collect([$request->user_id])
            ->merge($recipientsForBusiness($business))
            ->merge($request->participations()->with('businessProfile:id,user_id')->get()
                ->flatMap(fn ($participation) => $recipientsForBusiness($participation->businessProfile)))
            ->merge($request->quotes()->with('businessProfile:id,user_id')->get()
                ->flatMap(fn (LotRequestQuote $quote) => $recipientsForBusiness($quote->businessProfile)));
        }
        $recipientIds = $recipientIds
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique();

        $recipientIds = $recipientIds->reject(fn (int $id): bool => $id === (int) $actor?->id);

        if (! $actor?->isAdmin()) {
            $recipientIds = $recipientIds->merge(User::query()->where('role', 'admin')->pluck('id'));
        }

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
