<?php

namespace App\Services;

use App\Models\Market;
use App\Models\SampleRequest;
use App\Models\SampleRequestActivity;
use App\Models\SampleRequestDocument;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;

class SampleRequestService
{
    public function __construct(
        private readonly MarketService $markets,
        private readonly NotificationService $notifications,
    ) {}

    public function create(Market $market, User $requester, array $data): SampleRequest
    {
        $existing = SampleRequest::query()->where('submission_token', $data['submission_token'])->first();
        if ($existing) {
            if ((int) $existing->requester_user_id !== (int) $requester->id) {
                throw ValidationException::withMessages(['submission_token' => 'This submission token has already been used. Refresh the form and try again.']);
            }
            return $existing;
        }

        try {
            [$sampleRequest, $activity] = DB::transaction(function () use ($market, $requester, $data): array {
            $lockedMarket = Market::query()->lockForUpdate()->findOrFail($market->id);
            $lockedMarket->loadMissing('lot');
            $this->assertEligibleListing($lockedMarket, $requester);

            $sampleRequest = SampleRequest::query()->create([
                'reference' => 'SR-'.Str::upper((string) Str::ulid()),
                'submission_token' => $data['submission_token'],
                'market_id' => $lockedMarket->id,
                'lot_id' => $lockedMarket->lot_id,
                'requester_user_id' => $requester->id,
                'seller_user_id' => $lockedMarket->user_id,
                'quantity' => $data['quantity'],
                'unit' => strtolower($data['unit']),
                'purpose' => $data['purpose'],
                'requirements' => $data['requirements'] ?? null,
                'recipient_name' => $data['recipient_name'],
                'organisation' => $data['organisation'] ?? null,
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'],
                'destination_country' => $data['destination_country'],
                'city' => $data['city'],
                'delivery_address' => $data['delivery_address'],
                'postal_code' => $data['postal_code'] ?? null,
                'delivery_method' => $data['delivery_method'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'sample_cost_preference' => $data['sample_cost_preference'],
                'buyer_covers_shipping' => (bool) ($data['buyer_covers_shipping'] ?? false),
                'commercial_notes' => $data['commercial_notes'] ?? null,
                'status' => 'pending',
            ]);

            $activity = $this->record($sampleRequest, $requester, 'request_submitted', null, 'pending', 'Sample request submitted.');
            return [$sampleRequest, $activity];
            });
        } catch (QueryException $exception) {
            $duplicate = SampleRequest::query()->where('submission_token', $data['submission_token'])->first();
            if ($duplicate && (int) $duplicate->requester_user_id === (int) $requester->id) return $duplicate;
            throw $exception;
        }

        $this->notifyOtherParty($sampleRequest, $activity, $requester, 'Sample request received', 'A buyer submitted a sample request for your coffee listing.');
        return $sampleRequest;
    }

    public function sellerRespond(SampleRequest $sampleRequest, User $actor, string $action, ?string $message = null): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($action, $message, $actor): array {
            $this->assertParticipant($locked, $actor, 'seller');
            if (! in_array($locked->status, ['pending', 'clarification_requested'], true)) {
                throw ValidationException::withMessages(['status' => 'This request is no longer awaiting a seller response.']);
            }
            if (! in_array($action, ['accept', 'reject', 'clarify'], true)) {
                throw ValidationException::withMessages(['action' => 'Choose accept, reject or request clarification.']);
            }
            if (in_array($action, ['reject', 'clarify'], true) && mb_strlen(trim((string) $message)) < 5) {
                throw ValidationException::withMessages(['message' => $action === 'reject' ? 'Provide a reason for rejecting this request.' : 'Explain what information you need from the buyer.']);
            }

            $from = $locked->status;
            $to = match ($action) {
                'accept' => 'accepted',
                'reject' => 'rejected',
                default => 'clarification_requested',
            };
            $locked->status = $to;
            $locked->seller_response = trim((string) $message) ?: null;
            $locked->save();
            $event = match ($action) {
                'accept' => 'request_accepted',
                'reject' => 'request_rejected',
                default => 'clarification_requested',
            };
            return [$event, $from, $to, $locked->seller_response ?: 'Seller accepted the sample request.', []];
        });

        $this->notifyOtherParty($result['request'], $result['activity'], $actor, match ($result['activity']->event_type) {
            'request_accepted' => 'Sample request accepted',
            'request_rejected' => 'Sample request declined',
            default => 'More information requested',
        }, $result['activity']->message);
        return $result['request'];
    }

    public function provideClarification(SampleRequest $sampleRequest, User $actor, string $message): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor, $message): array {
            $this->assertParticipant($locked, $actor, 'buyer');
            if ($locked->status !== 'clarification_requested') {
                throw ValidationException::withMessages(['status' => 'The seller has not requested clarification.']);
            }
            $from = $locked->status;
            $locked->status = 'pending';
            $locked->save();
            return ['clarification_provided', $from, 'pending', trim($message), []];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Buyer provided clarification', $result['activity']->message);
        return $result['request'];
    }

    public function prepare(SampleRequest $sampleRequest, User $actor, ?string $notes): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor, $notes): array {
            $this->assertParticipant($locked, $actor, 'seller');
            if ($locked->status !== 'accepted') {
                throw ValidationException::withMessages(['status' => 'Only an accepted request can move to preparation.']);
            }
            $locked->status = 'preparing';
            $locked->preparation_notes = $notes;
            $locked->prepared_at = now();
            $locked->save();
            return ['preparation_started', 'accepted', 'preparing', $notes ?: 'Seller started preparing the sample.', []];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Sample preparation started', $result['activity']->message);
        return $result['request'];
    }

    public function dispatch(SampleRequest $sampleRequest, User $actor, array $data): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor, $data): array {
            $this->assertParticipant($locked, $actor, 'seller');
            if ($locked->status !== 'preparing') {
                throw ValidationException::withMessages(['status' => 'Only a prepared sample can be dispatched.']);
            }
            $locked->status = 'dispatched';
            $locked->courier = $data['courier'];
            $locked->tracking_reference = $data['tracking_reference'];
            $locked->dispatched_at = Carbon::parse($data['dispatch_date'])->startOfDay();
            $locked->expected_delivery_date = $data['expected_delivery_date'] ?? null;
            $locked->dispatch_notes = $data['dispatch_notes'] ?? null;
            $locked->save();
            return ['sample_dispatched', 'preparing', 'dispatched', 'Sample dispatched via '.$locked->courier.' · tracking '.$locked->tracking_reference, []];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Sample dispatched', $result['activity']->message);
        return $result['request'];
    }

    public function updateTracking(SampleRequest $sampleRequest, User $actor, array $data): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor, $data): array {
            $this->assertParticipant($locked, $actor, 'seller');
            if ($locked->status !== 'dispatched') {
                throw ValidationException::withMessages(['status' => 'Tracking can be updated after dispatch.']);
            }
            $locked->fill(collect($data)->only(['courier', 'tracking_reference', 'expected_delivery_date', 'dispatch_notes'])->all());
            $locked->save();
            $details = collect([
                isset($data['courier']) ? 'Courier: '.$data['courier'] : null,
                isset($data['tracking_reference']) ? 'Tracking: '.$data['tracking_reference'] : null,
                isset($data['expected_delivery_date']) ? 'Expected delivery: '.$data['expected_delivery_date'] : null,
                isset($data['dispatch_notes']) ? 'Dispatch notes updated' : null,
            ])->filter()->implode(' · ');
            return ['tracking_updated', 'dispatched', 'dispatched', $details ?: 'Seller updated sample tracking information.', collect($data)->only(['courier', 'tracking_reference', 'expected_delivery_date'])->all()];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Sample tracking updated', $result['activity']->message);
        return $result['request'];
    }

    public function confirmDelivery(SampleRequest $sampleRequest, User $actor): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor): array {
            $this->assertParticipant($locked, $actor, 'buyer');
            if ($locked->status !== 'dispatched') {
                throw ValidationException::withMessages(['status' => 'Receipt can only be confirmed after the sample is dispatched.']);
            }
            $locked->status = 'delivered';
            $locked->delivered_by_user_id = $actor->id;
            $locked->delivered_at = now();
            $locked->save();
            return ['sample_delivered', 'dispatched', 'delivered', 'Buyer confirmed receipt of the sample.', []];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Sample receipt confirmed', $result['activity']->message);
        return $result['request'];
    }

    public function cancel(SampleRequest $sampleRequest, User $actor): SampleRequest
    {
        $result = $this->mutate($sampleRequest, $actor, function (SampleRequest $locked) use ($actor): array {
            $this->assertParticipant($locked, $actor, 'buyer');
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only a pending sample request can be cancelled.']);
            }
            $locked->status = 'cancelled';
            $locked->cancelled_by_user_id = $actor->id;
            $locked->cancelled_at = now();
            $locked->save();
            return ['request_cancelled', 'pending', 'cancelled', 'Buyer cancelled the sample request.', []];
        });
        $this->notifyOtherParty($result['request'], $result['activity'], $actor, 'Sample request cancelled', $result['activity']->message);
        return $result['request'];
    }

    public function documentUploaded(SampleRequest $sampleRequest, User $actor, SampleRequestDocument $document): void
    {
        $activity = $this->record($sampleRequest, $actor, 'document_uploaded', $sampleRequest->status, $sampleRequest->status, 'A supporting document was added: '.$document->original_name, ['document_id' => $document->id]);
        $this->notifyOtherParty($sampleRequest, $activity, $actor, 'Sample request document added', 'A participant added a supporting document.');
    }

    private function mutate(SampleRequest $sampleRequest, User $actor, callable $change): array
    {
        return DB::transaction(function () use ($sampleRequest, $actor, $change): array {
            $locked = SampleRequest::query()->lockForUpdate()->findOrFail($sampleRequest->id);
            [$event, $from, $to, $message, $data] = $change($locked);
            $activity = $this->record($locked, $actor, $event, $from, $to, $message, $data);
            return ['request' => $locked, 'activity' => $activity];
        });
    }

    private function assertEligibleListing(Market $market, User $requester): void
    {
        if ($market->status !== 'live' || ! $market->is_public || ! $market->lot || ! $market->user_id) {
            throw ValidationException::withMessages(['market_id' => 'This listing is not eligible for sample requests.']);
        }
        if ((int) $market->user_id === (int) $requester->id) {
            throw ValidationException::withMessages(['market_id' => 'You cannot request a sample from your own listing.']);
        }
        if ((int) $market->lot->user_id !== (int) $market->user_id) {
            throw ValidationException::withMessages(['market_id' => 'The listing ownership could not be verified for a sample request.']);
        }
        if ($this->markets->availableListingQuantity($market) <= 0) {
            throw ValidationException::withMessages(['market_id' => 'This listing has no available quantity for a sample request.']);
        }
    }

    private function assertParticipant(SampleRequest $sampleRequest, User $actor, string $party): void
    {
        $expected = $party === 'seller' ? $sampleRequest->seller_user_id : $sampleRequest->requester_user_id;
        if ((int) $expected !== (int) $actor->id) {
            throw ValidationException::withMessages(['authorization' => 'You are not authorized to perform this sample request action.']);
        }
    }

    private function record(SampleRequest $sampleRequest, User $actor, string $event, ?string $from, ?string $to, ?string $message, array $data = []): SampleRequestActivity
    {
        return $sampleRequest->activities()->create([
            'actor_user_id' => $actor->id,
            'event_type' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'message' => $message,
            'event_data' => $data ?: null,
        ]);
    }

    private function notifyOtherParty(SampleRequest $sampleRequest, SampleRequestActivity $activity, User $actor, string $title, ?string $body): void
    {
        $recipientId = (int) $sampleRequest->requester_user_id === (int) $actor->id
            ? (int) $sampleRequest->seller_user_id
            : (int) $sampleRequest->requester_user_id;

        try {
            $marketReference = $sampleRequest->market?->lot_code ?: 'Listing #'.$sampleRequest->market_id;
            $this->notifications->notifyOnce(
                userId: $recipientId,
                type: 'sample_request_'.$activity->event_type,
                category: 'sample_request',
                title: $title,
                body: $sampleRequest->reference.' · '.$marketReference.' · '.($body ?: 'Sample request updated.'),
                priority: 'normal',
                actionUrl: route('sample-requests.show', $sampleRequest),
                icon: 'box',
                data: [
                    'actor_id' => $actor->id,
                    'actor_name' => $actor->name,
                    'action' => $activity->event_type,
                    'reference' => $sampleRequest->reference,
                    'listing_reference' => $marketReference,
                    'timestamp' => $activity->created_at?->toIso8601String(),
                ],
                source: $activity,
            );
        } catch (Throwable $exception) {
            Log::warning('Could not create sample request notification after the request event committed.', [
                'sample_request_id' => $sampleRequest->id,
                'sample_request_activity_id' => $activity->id,
                'exception' => $exception::class,
            ]);
        }
    }
}
