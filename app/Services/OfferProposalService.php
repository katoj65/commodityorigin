<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\Market;
use App\Models\NegotiationConversation;
use App\Models\Offer;
use App\Models\OfferProposal;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OfferProposalService
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** @param array<string, mixed> $data @return array{proposal: OfferProposal, created: bool} */
    public function submit(Offer $offer, User $buyer, array $data): array
    {
        abort_unless($buyer->canBuyCoffee(), 403);

        $existing = OfferProposal::query()->where('submission_token', $data['submission_token'])->first();
        if ($existing) {
            return ['proposal' => $this->assertSameSubmission($existing, $offer, $buyer, (int) $data['conversation_id']), 'created' => false];
        }

        try {
            return DB::transaction(function () use ($offer, $buyer, $data): array {
                $lockedOffer = Offer::query()->lockForUpdate()->findOrFail($offer->id);
                if ($lockedOffer->status !== 'pending' || ! $lockedOffer->market_id) {
                    throw ValidationException::withMessages(['offer' => 'This offer is not available for a new proposal.']);
                }

                $market = Market::query()->lockForUpdate()->find($lockedOffer->market_id);
                if (! $market || $market->status !== 'live') {
                    throw ValidationException::withMessages(['offer' => 'The listing for this offer is no longer available.']);
                }

                $sellerId = (int) $market->user_id;
                if ($sellerId <= 0 || $sellerId === (int) $buyer->id) {
                    throw ValidationException::withMessages(['offer' => 'You cannot submit a proposal on your own offer.']);
                }

                $conversation = NegotiationConversation::query()->lockForUpdate()->findOrFail((int) $data['conversation_id']);
                if ($conversation->context_type !== $lockedOffer->getMorphClass()
                    || (int) $conversation->context_id !== (int) $lockedOffer->id
                    || (int) $conversation->buyer_user_id !== (int) $buyer->id
                    || (int) $conversation->seller_user_id !== $sellerId) {
                    throw ValidationException::withMessages(['conversation_id' => 'This conversation does not belong to the selected offer.']);
                }

                $available = $market->available_quantity;
                if ($available === null && $market->quantity !== null) {
                    $available = max((float) $market->quantity - (float) ($market->reserved_quantity ?? 0), 0);
                }
                if ($available === null || (float) $available <= 0) {
                    throw ValidationException::withMessages(['quantity' => 'This offer has no available quantity for a proposal.']);
                }

                $unit = strtolower(trim((string) ($market->unit ?: 'kg')));
                $requestedHundredths = (int) round((float) $data['quantity'] * 100);
                $availableHundredths = (int) round((float) $available * 100);
                $minimumHundredths = (int) round((float) ($market->minimum_order_quantity ?? 0) * 100);
                if (strtolower(trim((string) $data['unit'])) !== $unit) {
                    throw ValidationException::withMessages(['unit' => 'Use the unit of measurement shown on this offer.']);
                }
                if ($requestedHundredths < max($minimumHundredths, 1)) {
                    throw ValidationException::withMessages(['quantity' => 'The proposal quantity must meet the offer’s minimum order.']);
                }
                if ($requestedHundredths > $availableHundredths) {
                    throw ValidationException::withMessages(['quantity' => 'The proposal quantity exceeds the offer’s current availability.']);
                }

                $proposal = OfferProposal::query()->create([
                    'proposal_number' => $this->newReference(),
                    'submission_token' => $data['submission_token'],
                    'offer_id' => $lockedOffer->id,
                    'market_id' => $market->id,
                    'negotiation_conversation_id' => $conversation->id,
                    'buyer_user_id' => $buyer->id,
                    'seller_user_id' => $sellerId,
                    'quantity' => $data['quantity'],
                    'unit' => $unit,
                    'proposed_price' => $data['proposed_price'],
                    'currency' => strtoupper($data['currency']),
                    'destination' => $data['destination'],
                    'preferred_delivery_date' => $data['preferred_delivery_date'],
                    'incoterm' => $lockedOffer->incoterm,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);

                $chatMessage = Chat::query()->create([
                    'user_id' => $buyer->id,
                    'negotiation_conversation_id' => $conversation->id,
                    'offer_proposal_id' => $proposal->id,
                    'role' => 'user',
                    'status' => 'sent',
                    'message' => $this->proposalChatMessage($proposal),
                ]);
                $conversation->update(['last_message_at' => $chatMessage->created_at]);

                DB::afterCommit(fn () => $this->notifySeller($proposal, $buyer, $lockedOffer, $chatMessage));

                return ['proposal' => $proposal, 'created' => true];
            }, 3);
        } catch (QueryException $exception) {
            $duplicate = OfferProposal::query()->where('submission_token', $data['submission_token'])->first();
            if (! $duplicate) {
                throw $exception;
            }

            return ['proposal' => $this->assertSameSubmission($duplicate, $offer, $buyer, (int) $data['conversation_id']), 'created' => false];
        }
    }

    private function assertSameSubmission(OfferProposal $proposal, Offer $offer, User $buyer, int $conversationId): OfferProposal
    {
        if ((int) $proposal->offer_id !== (int) $offer->id
            || (int) $proposal->buyer_user_id !== (int) $buyer->id
            || (int) $proposal->negotiation_conversation_id !== $conversationId) {
            throw ValidationException::withMessages(['submission_token' => 'This submission reference has already been used for a different proposal.']);
        }

        return $proposal;
    }

    private function newReference(): string
    {
        do {
            $reference = 'PROP-'.now()->format('ymd').'-'.Str::upper(Str::random(7));
        } while (OfferProposal::query()->where('proposal_number', $reference)->exists());

        return $reference;
    }

    private function proposalChatMessage(OfferProposal $proposal): string
    {
        return implode("\n", [
            'Proposal submitted · '.$proposal->proposal_number,
            'Quantity: '.number_format((float) $proposal->quantity, 2).' '.$proposal->unit,
            'Proposed price: '.$proposal->currency.' '.number_format((float) $proposal->proposed_price, 2).' / '.$proposal->unit,
            'Destination: '.$proposal->destination,
            'Preferred delivery date: '.$proposal->preferred_delivery_date->format('d M Y'),
        ]);
    }

    private function notifySeller(OfferProposal $proposal, User $buyer, Offer $offer, Chat $chatMessage): void
    {
        try {
            $actionUrl = route('offers.show', [
                'offer' => $offer->id,
                'conversation' => $proposal->negotiation_conversation_id,
            ]);

            $this->notifications->notifyOnce(
                userId: (int) $proposal->seller_user_id,
                type: 'offer_proposal_submitted',
                category: 'offers',
                title: 'New proposal for '.$offer->offer_number,
                body: $buyer->name.' proposed '.number_format((float) $proposal->quantity, 2).' '.$proposal->unit.' at '.$proposal->currency.' '.number_format((float) $proposal->proposed_price, 2).'.',
                priority: 'normal',
                actionUrl: $actionUrl,
                icon: 'bi bi-file-earmark-text',
                data: [
                    'proposal_id' => $proposal->id,
                    'proposal_reference' => $proposal->proposal_number,
                    'message_id' => $chatMessage->id,
                    'offer_id' => $offer->id,
                    'offer_reference' => $offer->offer_number,
                    'actor_id' => $buyer->id,
                    'conversation_id' => $proposal->negotiation_conversation_id,
                ],
                source: $proposal,
            );
        } catch (Throwable $exception) {
            Log::error('Failed to create offer proposal notification.', [
                'offer_proposal_id' => $proposal->id,
                'seller_user_id' => $proposal->seller_user_id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
