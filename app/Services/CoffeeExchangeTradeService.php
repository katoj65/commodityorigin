<?php

namespace App\Services;

use App\Models\Market;
use App\Models\Auction;
use App\Models\AuctionEvent;
use App\Models\Lot;
use App\Models\Order;
use App\Models\OrderShipmentEvent;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseAgreementSignature;
use App\Models\User;
use App\Support\WeightMath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CoffeeExchangeTradeService
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** Called inside the agreement-signing transaction after both signatures exist. */
    public function activateSignedAgreement(PurchaseAgreement $agreement): Order
    {
        return DB::transaction(function () use ($agreement): Order {
            $lockedAgreement = PurchaseAgreement::query()->lockForUpdate()->findOrFail($agreement->id);
            $existing = Order::query()->where('purchase_agreement_id', $lockedAgreement->id)->first();
            if ($existing) {
                return $existing;
            }

            return $this->createTradeFromSignedAgreement($lockedAgreement);
        });
    }

    private function createTradeFromSignedAgreement(PurchaseAgreement $agreement): Order
    {
        $agreement->loadMissing(['lotRequest.market', 'quote.seller', 'quoteVersion']);
        $request = $agreement->lotRequest;
        $quote = $agreement->quote;
        $marketId = $request?->market_id;

        if (! $marketId) {
            throw ValidationException::withMessages(['agreement' => 'A trade can only be activated from a listing-specific enquiry.']);
        }

        if ($agreement->status !== 'fully_signed' || ! $quote || (int) $quote->market_id !== (int) $marketId
            || ! $agreement->quoteVersion || (int) $quote->current_version !== (int) $agreement->quoteVersion->version
            || $agreement->quoteVersion->status !== 'terms_agreed'
            || ! $agreement->signed_document_path || ! $agreement->signed_document_hash) {
            throw ValidationException::withMessages(['agreement' => 'The signed agreement does not match the enquiry listing.']);
        }

        $market = Market::query()->lockForUpdate()->with('lot')->findOrFail($marketId);
        $lotId = (int) ($market->lot_id ?? 0);
        if ($lotId < 1) {
            throw ValidationException::withMessages(['agreement' => 'This listing is not linked to a physical coffee lot.']);
        }
        $lot = Lot::query()->lockForUpdate()->findOrFail($lotId);
        if (Market::query()->where('lot_id', $lotId)->whereKeyNot($market->id)->exists()) {
            throw ValidationException::withMessages(['agreement' => 'This physical lot has multiple market listings. Stock must be reconciled before a trade can be reserved.']);
        }

        $buyerId = (int) ($request->user_id ?? $request->created_by_user_id);
        $sellerId = (int) ($quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id);

        if (! $lot || (int) $market->user_id !== $sellerId || (int) $lot->user_id !== $sellerId || $buyerId === $sellerId) {
            throw ValidationException::withMessages(['agreement' => 'Listing ownership or transaction parties changed; this trade cannot be activated.']);
        }

        $signatures = PurchaseAgreementSignature::query()->where('purchase_agreement_id', $agreement->id)->get();
        $signatureRoles = $signatures->pluck('party_role')->sort()->values()->all();
        $buyerSignature = $signatures->firstWhere('party_role', 'buyer');
        $sellerSignature = $signatures->firstWhere('party_role', 'seller');
        if ($signatureRoles !== ['buyer', 'seller']
            || (int) $buyerSignature?->signer_user_id !== $buyerId
            || (int) $sellerSignature?->signer_user_id !== $sellerId
            || ! $buyerSignature?->consent_to_sign || ! $sellerSignature?->consent_to_sign
            || ! $buyerSignature?->signed_at || ! $sellerSignature?->signed_at
            || $signatures->contains(fn (PurchaseAgreementSignature $signature): bool => ! hash_equals((string) $agreement->agreement_hash, (string) $signature->agreement_hash))) {
            throw ValidationException::withMessages(['agreement' => 'Both transaction parties must sign the same agreement version before a trade is created.']);
        }

        $commercial = data_get($agreement->agreement_data, 'commercial', []);
        $signedQuantity = (string) data_get($commercial, 'quantity', '');
        $signedUnit = strtolower((string) data_get($commercial, 'unit', ''));
        $signedUnitPrice = (string) data_get($commercial, 'unit_price', '');
        $signedTotal = (string) data_get($commercial, 'total_value', '');
        $signedCurrency = strtoupper((string) data_get($commercial, 'currency', ''));
        $quoteSnapshot = $agreement->quoteVersion->quote_data ?? [];
        if ($signedQuantity === '' || ! $this->hasHundredthsPrecision($signedQuantity)
            || $signedUnit === '' || $signedUnitPrice === '' || $signedTotal === '' || $signedCurrency === ''
            || number_format((float) $signedQuantity, 2, '.', '') !== number_format((float) data_get($quoteSnapshot, 'quantity', 0), 2, '.', '')
            || $signedUnit !== strtolower((string) data_get($quoteSnapshot, 'unit', ''))
            || number_format((float) $signedUnitPrice, 4, '.', '') !== number_format((float) data_get($quoteSnapshot, 'unit_price', 0), 4, '.', '')
            || number_format((float) $signedTotal, 4, '.', '') !== number_format((float) data_get($quoteSnapshot, 'total_value', 0), 4, '.', '')
            || $signedCurrency !== strtoupper((string) data_get($quoteSnapshot, 'currency', ''))) {
            throw ValidationException::withMessages(['agreement' => 'The commercial terms in the signed agreement do not match the agreed quotation version.']);
        }

        // Withdrawal stops new enquiries and quotations, but must not revoke
        // an agreement that both parties have already signed.
        if (! in_array($market->status, ['live', 'withdrawn'], true) || ! $market->is_public || ! $lot->isMarketEligible()) {
            throw ValidationException::withMessages(['agreement' => 'This physical lot is no longer available for trade.']);
        }

        if ($signedUnit !== strtolower((string) $market->unit)) {
            throw ValidationException::withMessages(['agreement' => 'The agreed quantity unit no longer matches the listing.']);
        }

        $quantityUnits = WeightMath::toHundredths($signedQuantity);
        $availableUnits = $market->available_quantity !== null
            ? WeightMath::toHundredths($market->available_quantity)
            : max(WeightMath::toHundredths($market->quantity) - WeightMath::toHundredths($market->reserved_quantity), 0);
        $reservedUnits = WeightMath::toHundredths($market->reserved_quantity);
        $totalUnits = WeightMath::toHundredths($market->quantity);

        if ($quantityUnits <= 0
            || $quantityUnits < WeightMath::toHundredths($market->minimum_order_quantity)
            || $quantityUnits > $availableUnits
            || $availableUnits + $reservedUnits > $totalUnits) {
            throw ValidationException::withMessages(['agreement' => 'The listing no longer has enough unreserved stock for this agreement.']);
        }

        $market->forceFill([
            'available_quantity' => WeightMath::fromHundredths($availableUnits - $quantityUnits),
            'reserved_quantity' => WeightMath::fromHundredths($reservedUnits + $quantityUnits),
        ])->save();

        $order = Order::query()->create([
            'order_number' => $this->newOrderNumber(),
            'type' => 'coffee_exchange_trade',
            'buyer_id' => $buyerId,
            'seller_id' => $sellerId,
            'market_id' => $market->id,
            'lot_request_id' => $request->id,
            'purchase_agreement_id' => $agreement->id,
            'crop_type' => data_get($agreement->agreement_data, 'coffee.crop_type') ?: ($market->type ?: $request->crop_type),
            'variety' => data_get($agreement->agreement_data, 'coffee.variety') ?: $lot->variety,
            'grade' => data_get($agreement->agreement_data, 'coffee.grade') ?: $lot->grade,
            'quantity' => $signedQuantity,
            'unit' => data_get($commercial, 'unit'),
            'unit_price' => $signedUnitPrice,
            'total_amount' => $signedTotal,
            'currency' => $signedCurrency,
            'payment_method' => data_get($commercial, 'payment_terms'),
            'notes' => 'Coffee Exchange trade from '.$agreement->agreement_reference,
            'status' => 'confirmed',
        ]);

        return $order;
    }

    public function cancelTrade(Order $order, User $actor): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->type !== 'coffee_exchange_trade'
                || ! in_array((int) $actor->id, [(int) $lockedOrder->buyer_id, (int) $lockedOrder->seller_id], true)
                || ! in_array($lockedOrder->status, ['pending', 'confirmed'], true)
                || $lockedOrder->stock_released_at) {
                throw ValidationException::withMessages(['status' => 'This trade can no longer be cancelled.']);
            }

            $market = Market::query()->lockForUpdate()->findOrFail($lockedOrder->market_id);
            $reservedUnits = WeightMath::toHundredths($market->reserved_quantity);
            $availableUnits = WeightMath::toHundredths($market->available_quantity);
            $quantityUnits = WeightMath::toHundredths($lockedOrder->quantity);
            if ($reservedUnits < $quantityUnits || $availableUnits + $reservedUnits > WeightMath::toHundredths($market->quantity)) {
                throw ValidationException::withMessages(['status' => 'The listing reservation no longer reconciles with its available stock.']);
            }
            $market->forceFill([
                'available_quantity' => WeightMath::fromHundredths($availableUnits + $quantityUnits),
                'reserved_quantity' => WeightMath::fromHundredths($reservedUnits - $quantityUnits),
            ])->save();
            $lockedOrder->update(['status' => 'cancelled', 'stock_released_at' => now()]);
            if ($lockedOrder->auction_id) {
                $auction = Auction::query()->lockForUpdate()->find($lockedOrder->auction_id);
                if ($auction && $auction->status === 'awarded') {
                    $auction->update(['status' => 'cancelled', 'cancelled_at' => now(), 'outcome_reason' => 'The awarded trade was cancelled by a transaction participant.']);
                    AuctionEvent::query()->create(['auction_id' => $auction->id, 'actor_user_id' => $actor->id, 'event' => 'trade_cancelled', 'details' => ['order_id' => $lockedOrder->id], 'created_at' => now()]);
                }
            }

            $recipientId = (int) $lockedOrder->buyer_id === (int) $actor->id
                ? (int) $lockedOrder->seller_id : (int) $lockedOrder->buyer_id;
            $this->notifyTradeParticipant($lockedOrder, $actor, $recipientId, 'trade_cancelled', 'Coffee trade cancelled', 'Trade '.$lockedOrder->order_number.' was cancelled and its stock reservation was released.');

            return $lockedOrder->refresh();
        });
    }

    public function completeDelivery(Order $order, User $buyer): Order
    {
        return DB::transaction(function () use ($order, $buyer): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->type !== 'coffee_exchange_trade'
                || (int) $lockedOrder->buyer_id !== (int) $buyer->id
                || $lockedOrder->status !== 'shipped'
                || ! $lockedOrder->shipmentEvents()->where('status', 'dispatched')->exists()) {
                throw ValidationException::withMessages(['delivery' => 'Only the buyer can confirm delivery of a shipped Coffee Exchange trade.']);
            }

            $market = Market::query()->lockForUpdate()->findOrFail($lockedOrder->market_id);
            $reservedUnits = WeightMath::toHundredths($market->reserved_quantity);
            $availableUnits = WeightMath::toHundredths($market->available_quantity);
            $quantityUnits = WeightMath::toHundredths($lockedOrder->quantity);
            if ($reservedUnits < $quantityUnits || $availableUnits + $reservedUnits > WeightMath::toHundredths($market->quantity)) {
                throw ValidationException::withMessages(['delivery' => 'The listing reservation no longer reconciles with this trade.']);
            }
            $market->forceFill([
                'reserved_quantity' => WeightMath::fromHundredths($reservedUnits - $quantityUnits),
            ])->save();
            $lockedOrder->update(['status' => 'delivered', 'stock_released_at' => now()]);
            if ($lockedOrder->auction_id) {
                $auction = Auction::query()->lockForUpdate()->find($lockedOrder->auction_id);
                if ($auction && $auction->status === 'awarded') {
                    $auction->update(['status' => 'completed']);
                    AuctionEvent::query()->create(['auction_id' => $auction->id, 'actor_user_id' => $buyer->id, 'event' => 'trade_completed', 'details' => ['order_id' => $lockedOrder->id], 'created_at' => now()]);
                }
            }

            $deliveryEvent = OrderShipmentEvent::query()->create([
                'order_id' => $lockedOrder->id,
                'reported_by_user_id' => $buyer->id,
                'status' => 'delivered',
                'notes' => 'Delivery confirmed by buyer.',
                'event_at' => now(),
            ]);
            $this->notifyTradeParticipant($lockedOrder, $buyer, (int) $lockedOrder->seller_id, 'trade_delivered', 'Delivery confirmed', 'The buyer confirmed delivery for trade '.$lockedOrder->order_number.'.', $deliveryEvent);

            return $lockedOrder->refresh();
        });
    }

    public function recordShipmentEvent(Order $order, User $actor, array $data): OrderShipmentEvent
    {
        return DB::transaction(function () use ($order, $actor, $data): OrderShipmentEvent {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->type !== 'coffee_exchange_trade'
                || (int) $lockedOrder->seller_id !== (int) $actor->id
                || ! in_array($lockedOrder->status, ['processing', 'shipped'], true)) {
                throw ValidationException::withMessages(['shipment' => 'Only the seller can add tracking updates after inspection is complete.']);
            }

            $lastStatus = $lockedOrder->shipmentEvents()->reorder()->latest('event_at')->latest('id')->value('status');
            $milestones = ['dispatched', 'in_transit', 'customs', 'arrived_at_destination', 'out_for_delivery'];
            $nextIndex = $lastStatus === null ? -1 : array_search($lastStatus, $milestones, true);
            $selectedIndex = array_search($data['status'], $milestones, true);
            if ($nextIndex === false || $selectedIndex === false || $selectedIndex <= $nextIndex) {
                throw ValidationException::withMessages(['status' => 'Shipment milestones must be recorded once in order, beginning with dispatch.']);
            }

            if ($data['status'] === 'dispatched' && blank($data['tracking_number'] ?? null) && blank($data['tracking_url'] ?? null)) {
                throw ValidationException::withMessages(['tracking_number' => 'Add a tracking number or tracking URL before recording dispatch.']);
            }

            $event = $lockedOrder->shipmentEvents()->create([
                ...$data,
                'reported_by_user_id' => $actor->id,
                'event_at' => now(),
            ]);
            $this->notifyTradeParticipant(
                $lockedOrder,
                $actor,
                (int) $lockedOrder->buyer_id,
                'trade_shipment_'.$event->status,
                'Shipment milestone recorded',
                'The seller recorded '.$event->status.' for trade '.$lockedOrder->order_number.'.',
                $event,
            );

            return $event;
        });
    }

    private function notifyTradeParticipant(
        Order $order,
        User $actor,
        int $recipientId,
        string $type,
        string $title,
        string $body,
        ?Model $source = null,
    ): void {
        if ($recipientId <= 0 || $recipientId === (int) $actor->id) return;

        $source ??= $order;
        DB::afterCommit(fn () => $this->notifications->notify(
            $recipientId,
            $type,
            $order->auction_id ? 'auction' : 'trade',
            $title,
            $body,
            'normal',
            route('exchange.trades.show', $order),
            'Van',
            [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'auction_id' => $order->auction_id,
                'actor_user_id' => $actor->id,
                'actor_name' => $actor->name,
                'action' => $type,
                'occurred_at' => now()->toIso8601String(),
            ],
            $source,
        ));
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'CEX-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    private function hasHundredthsPrecision(string $quantity): bool
    {
        if (! preg_match('/^\d+(?:\.(\d+))?$/', trim($quantity), $matches)) {
            return false;
        }

        return strlen(rtrim($matches[1] ?? '', '0')) <= 2;
    }
}
