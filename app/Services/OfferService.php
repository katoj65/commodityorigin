<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\OfferProposal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferService
{
    public function __construct(
        private readonly OfferOrderService $offerOrders,
    ) {
    }

    /**
     * Get a base query builder for offers.
     */
    public function query(): Builder
    {
        return Offer::query();
    }

    /**
     * Get every offer in the marketplace, open offers surfaced first (so
     * buyers see what's actually available to act on before anything
     * already in progress or settled), newest within each group.
     *
     * @return Collection<int, Offer>
     */
    public function allOrderedByStatus(): Collection
    {
        return $this->query()
            ->with(['user', 'market.user'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('status')
            ->latest()
            ->get();
    }

    /**
     * How many offers are currently open — awaiting a buyer/counterparty
     * action — for the Exchange page's Offers tab stat.
     */
    public function countOpen(): int
    {
        return $this->query()->where('status', 'open')->count();
    }

    /**
     * Counts for the Offers hub summary, using statuses supported by the
     * offers table's current lifecycle.
     *
     * @return array<string, mixed>
     */
    public function pipelineStats(): array
    {
        return [
            'openOffers' => $this->query()->where('status', 'open')->count(),
            'pendingOffers' => $this->query()->where('status', 'pending')->count(),
            'confirmedOffers' => $this->query()->where('status', 'confirmed')->count(),
            'totalOffers' => $this->query()->count(),
        ];
    }

    /**
     * Validate and apply a buyer's terms against an open offer listing —
     * the Offers hub's "Make an Offer" modal. Only offers still in `open`
     * status are eligible, and the listing's own seller (the referenced
     * market's owner) cannot make an offer on their own listing. On
     * success the offer moves into `pending` review carrying the buyer's
     * proposed quantity/price/notes.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitOffer(Offer $offer, int $userId, array $data): Offer
    {
        if ($offer->status !== 'open') {
            throw ValidationException::withMessages([
                'status' => 'This offer is no longer open for new terms.',
            ]);
        }

        if ($offer->market && $offer->market->user_id === $userId) {
            throw ValidationException::withMessages([
                'status' => 'You cannot make an offer on your own listing.',
            ]);
        }

        $quantity = (float) $data['quantity'];
        $price = (float) $data['price'];
        $incoterm = $data['incoterm'];
        $notes = $data['message'] ?? null;

        return DB::transaction(function () use ($offer, $userId, $quantity, $price, $incoterm, $notes) {
            $offer->update([
                'user_id' => $userId,
                'quantity' => $quantity,
                'unit_price' => $price,
                'incoterm' => $incoterm,
                'total_amount' => $quantity * $price,
                'notes' => $notes,
                'status' => 'pending',
            ]);

            $offer->refresh();

            $this->offerOrders->createFromOffer($offer, $offer->incoterm);

            return $offer;
        });
    }

    /**
     * Shape an offer for the Offers hub table, from the perspective of the
     * given user (whichever side of the deal they're on). The seller is
     * derived from the offer's market listing (the listing's own `user`),
     * while the offer's own `user` is the buyer who placed it. Joined
     * against the market listing (via the eager-loaded `market` relation)
     * for the lot's real name/origin when the offer references one.
     *
     * @return array<string, mixed>
     */
    public function shapeForUser(Offer $offer, int $userId): array
    {
        $market = $offer->market;
        $seller = $market?->user;
        $buyer = $offer->user;
        $isSeller = $seller?->id === $userId;
        $counterparty = $isSeller ? $buyer : $seller;

        return [
            'recordId' => $offer->id,
            'id' => $offer->offer_number,
            'name' => $market?->name ?: trim("{$offer->crop_type} {$offer->variety} {$offer->grade}"),
            'origin' => $market?->origin ?: ($offer->variety ?: 'Uganda'),
            'qty' => number_format((float) $offer->quantity).' kg',
            'price' => '$'.number_format((float) $offer->unit_price, 2).'/kg',
            'counterparty' => $counterparty?->name ?? ($isSeller ? 'Awaiting buyer' : 'Unknown seller'),
            'counterpartyNote' => $isSeller ? 'Buyer' : 'Seller',
            'verified' => false,
            'validUntil' => 'Posted '.$offer->created_at->format('d M Y'),
            'status' => ucfirst($offer->status),
            'statusTone' => $this->statusTone($offer->status),
            'action' => 'View',
            'actionTone' => 'primary',
        ];
    }

    /**
     * Shape a single offer for the Offer Profile page, from the given
     * user's side of the deal, using the current offer, market listing,
     * linked lot, and participant records.
     *
     * @return array<string, mixed>
     */
    public function shapeProfile(Offer $offer, int $userId): array
    {
        $market = $offer->market;
        $seller = $market?->user;
        $buyer = $offer->user;
        $isSeller = $seller?->id === $userId;
        $lot = $market?->lot;
        $availableQuantity = $market?->available_quantity;

        if ($market && $availableQuantity === null && $market->quantity !== null) {
            $availableQuantity = max(
                (float) $market->quantity - (float) ($market->reserved_quantity ?? 0),
                0,
            );
        }

        $negotiationHistory = $offer->proposals
            ->map(fn (OfferProposal $proposal): array => [
            'id' => 'proposal-'.$proposal->id,
            'reference' => $proposal->proposal_number,
            'label' => 'Participant proposal',
            'participant' => (int) $proposal->buyer_user_id === $userId
                ? 'Your proposal · '.$proposal->buyer?->name
                : 'Buyer proposal',
            'quantity' => (float) $proposal->quantity,
            'unit' => $proposal->unit,
            'price' => (float) $proposal->proposed_price,
            'currency' => $proposal->currency,
            'destination' => $proposal->destination,
            'delivery' => $proposal->incoterm,
            'preferredDeliveryDate' => $proposal->preferred_delivery_date?->format('d M Y'),
            'status' => $proposal->status,
            'submittedAt' => $proposal->submitted_at?->format('d M Y, H:i'),
            'notes' => $proposal->notes,
        ])->values()->all();

        return [
            'id' => $offer->id,
            'reference' => $offer->offer_number,
            'status' => $offer->status,
            'commodity' => trim("{$offer->crop_type} {$offer->variety} {$offer->grade}"),
            'cropType' => $offer->crop_type,
            'variety' => $offer->variety,
            'grade' => $offer->grade,
            'lotName' => $market?->title,
            'lotCode' => $market?->lot_code,
            'origin' => $market?->origin,
            'quantityKg' => (float) $offer->quantity,
            'unitPrice' => (float) $offer->unit_price,
            'totalAmount' => (float) $offer->total_amount,
            'currency' => $offer->currency,
            'createdAt' => $offer->created_at?->format('d M Y, H:i'),
            'createdAtIso' => $offer->created_at?->toIso8601String(),
            'updatedAt' => $offer->updated_at?->format('d M Y, H:i'),
            'incoterm' => $offer->incoterm,
            'notes' => $offer->notes,
            'buyerName' => $buyer?->name,
            'sellerName' => $seller?->name,
            'counterpartyName' => $isSeller ? $buyer?->name : $seller?->name,
            'isSeller' => $isSeller,
            'negotiationHistory' => $negotiationHistory,
            'market' => $market ? [
                'id' => $market->id,
                'title' => $market->title,
                'status' => $market->status,
                'origin' => $market->origin,
                'type' => $market->type,
                'process' => $market->process,
                'quantity' => $market->quantity !== null ? (float) $market->quantity : null,
                'availableQuantity' => $availableQuantity !== null ? (float) $availableQuantity : null,
                'unit' => $market->unit,
                'currency' => $market->currency,
                'pricePerUnit' => $market->price_per_unit !== null ? (float) $market->price_per_unit : null,
                'deliveryLocation' => $market->delivery_location,
                'deliveryTerms' => $market->delivery_terms,
                'incoterm' => $market->incoterm,
                'paymentTerms' => $market->payment_terms,
                'availableFrom' => $market->available_from,
                'deliveryMethod' => $market->delivery_method,
            ] : null,
            'lot' => $lot ? [
                'lotNumber' => $lot->lot_number,
                'lotName' => $lot->lot_name,
                'grade' => $lot->grade,
                'variety' => $lot->variety,
                'origin' => $lot->origin,
                'region' => $lot->region,
                'process' => $lot->process,
                'yearOfHarvest' => $lot->year_of_harvest,
                'netWeightKg' => $lot->net_weight_kg !== null ? (float) $lot->net_weight_kg : null,
                'qualityScore' => $lot->quality_score !== null ? (float) $lot->quality_score : null,
                'screen' => $lot->screen,
                'moisture' => $lot->moisture !== null ? (float) $lot->moisture : null,
                'defectsPercentage' => $lot->defects_percentage !== null ? (float) $lot->defects_percentage : null,
                'packagingType' => $lot->packaging_type,
                'flavor' => $lot->flavor,
                'sensory' => $lot->sensoryProfile ? [
                    'flavorNotes' => $lot->sensoryProfile->flavor_notes ?? [],
                    'fragranceNotes' => $lot->sensoryProfile->fragrance_notes ?? [],
                    'cuppingNotes' => $lot->sensoryProfile->cupping_notes,
                ] : null,
            ] : null,
        ];
    }

    /**
     * The status pill's color tone.
     */
    private function statusTone(string $status): string
    {
        return match ($status) {
            'open' => 'primary',
            'pending' => 'secondary',
            'confirmed', 'delivered', 'bought' => 'accepted',
            'processing', 'shipped' => 'tertiary',
            'cancelled' => 'neutral',
            default => 'neutral',
        };
    }
}
