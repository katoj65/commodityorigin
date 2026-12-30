<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use App\Models\AgriculturalInput;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SellerSettlement;
use App\Models\User;
use App\Models\UserOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\WeightMath;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly WalletService $wallets,
        private readonly EscrowService $escrow,
        private readonly UserOrderService $userOrders,
    ) {
    }

    /**
     * Place an order for every active item in the buyer's cart — one Order
     * per line item (a coffee lot or a store input), paid either from the
     * buyer's wallet (moved through escrow into the seller's wallet
     * immediately) or by card (no funds move through this app; card
     * details are never sent here beyond a masked last 4 digits for the
     * receipt).
     *
     * @param  array<string, mixed>  $delivery
     * @param  array<string, mixed>|null  $card
     */
    public function placeOrder(User $buyer, string $paymentMethod, array $delivery, ?array $card = null): UserOrder
    {
        $items = $this->cart->forUser($buyer->id);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        if ($items->contains(fn (CartItem $item) => $item->cartable_type === Market::class)) {
            throw ValidationException::withMessages(['cart' => 'Coffee listings require seller quotation and a signed purchase agreement before order creation or payment.']);
        }

        $items = $items->values();

        return DB::transaction(function () use ($buyer, $paymentMethod, $delivery, $card, $items) {
            $orders = $items->map(fn (CartItem $item) => $this->placeItemOrder($buyer, $item, $paymentMethod, $delivery, $card));

            return $this->userOrders->createFromCheckout($buyer, $items, $paymentMethod, $orders);
        });
    }

    /**
     * Record a successful simulated card payment and create one order and
     * one scheduled demo settlement per seller. Card fields never enter this
     * method; the browser submits only the idempotency key and confirmation.
     */
    public function placeDemoCoffeePayment(User $buyer, string $idempotencyKey): Payment
    {
        return DB::transaction(function () use ($buyer, $idempotencyKey): Payment {
            // Serialise checkouts for the same buyer so a retry with the same
            // token can never create a second payment or a second set of orders.
            User::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();

            $existing = Payment::query()
                ->where('buyer_id', $buyer->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing->load(['orders.seller', 'orders.items.market.lot', 'settlements']);
            }

            $items = CartItem::query()
                ->where('user_id', $buyer->id)
                ->where('status', CartItem::STATUS_ACTIVE)
                ->orderBy('cartable_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty or this purchase was already completed.']);
            }

            if ($items->contains(fn (CartItem $item) => $item->cartable_type !== Market::class)) {
                throw ValidationException::withMessages(['cart' => 'Complete coffee purchases separately from store items.']);
            }

            $prepared = [];
            foreach ($items as $item) {
                $market = Market::query()->with('lot')->lockForUpdate()->find($item->cartable_id);
                if (! $market || ! $market->lot || (int) $market->lot_id !== (int) $item->physical_lot_id
                    || ! $market->user_id
                    || (int) ($item->listing_snapshot['seller_id'] ?? 0) !== (int) $market->user_id
                    || ! $market->lot->isMarketEligible()
                    || (int) $market->user_id !== (int) $market->lot->user_id) {
                    throw ValidationException::withMessages(['cart' => 'A coffee listing or its linked physical lot is no longer eligible. Review your cart.']);
                }

                $this->cart->validateCoffeeListing($market, (int) $buyer->id, (float) $item->quantity);
                $quantity = WeightMath::toHundredths($item->quantity);
                $minimum = WeightMath::toHundredths($market->minimum_order_quantity ?? 0);
                $available = $market->available_quantity !== null
                    ? WeightMath::toHundredths($market->available_quantity)
                    : max(WeightMath::toHundredths($market->quantity) - WeightMath::toHundredths($market->reserved_quantity), 0);
                $reserved = WeightMath::toHundredths($market->reserved_quantity ?? 0);
                $listed = WeightMath::toHundredths($market->quantity ?? 0);

                if ($quantity < $minimum) {
                    throw ValidationException::withMessages(['cart' => "The quantity for {$market->lot_code} is below its minimum order of {$market->minimum_order_quantity} {$market->unit}."]);
                }
                if ($quantity <= 0 || $quantity > $available || $available + $reserved > $listed) {
                    throw ValidationException::withMessages(['cart' => "The available quantity for {$market->lot_code} changed. Update the cart and try again."]);
                }
                if (! is_numeric($market->price_per_unit) || (float) $market->price_per_unit <= 0 || ! $market->currency) {
                    throw ValidationException::withMessages(['cart' => "The listing {$market->lot_code} does not have valid current price terms."]);
                }

                $lineSubtotal = BigDecimal::of((string) $market->price_per_unit)
                    ->multipliedBy((string) $item->getRawOriginal('quantity'))
                    ->toScale(2, RoundingMode::HalfUp)
                    ->__toString();

                $prepared[] = [
                    'cart_item' => $item,
                    'market' => $market,
                    'seller_id' => (int) $market->user_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $market->price_per_unit,
                    'currency' => strtoupper((string) $market->currency),
                    'subtotal' => $lineSubtotal,
                    'available' => $available,
                    'reserved' => $reserved,
                ];
            }

            $currencies = collect($prepared)->pluck('currency')->unique();
            if ($currencies->count() !== 1) {
                throw ValidationException::withMessages(['cart' => 'All listings in one demo checkout must use the same currency. Remove listings in another currency before continuing.']);
            }

            $confirmedAt = now();
            $currency = (string) $currencies->first();
            $total = array_reduce(
                $prepared,
                fn (BigDecimal $sum, array $line): BigDecimal => $sum->plus($line['subtotal']),
                BigDecimal::zero(),
            )->toScale(4, RoundingMode::HalfUp)->__toString();
            $payment = Payment::query()->create([
                'reference' => 'DPM-'.strtoupper((string) Str::ulid()),
                'buyer_id' => $buyer->id,
                'amount' => $total,
                'currency' => $currency,
                'payment_method' => 'simulated_credit_debit_card',
                'status' => 'confirmed',
                'confirmed_at' => $confirmedAt,
                'is_demo' => true,
                'idempotency_key' => $idempotencyKey,
            ]);

            $orders = [];
            foreach (collect($prepared)->groupBy('seller_id') as $sellerId => $sellerLines) {
                $sellerSubtotal = $sellerLines
                    ->reduce(fn (BigDecimal $sum, array $line): BigDecimal => $sum->plus($line['subtotal']), BigDecimal::zero())
                    ->toScale(4, RoundingMode::HalfUp)
                    ->__toString();
                $destinations = $sellerLines->map(fn (array $line) => data_get($line['cart_item']->requirements, 'destination'))->filter()->unique()->values();
                $commercialNotes = $sellerLines->map(function (array $line): ?string {
                    $requirements = $line['cart_item']->requirements ?? [];
                    $parts = collect([
                        'Listing '.($line['market']->lot_code ?: '#'.$line['market']->id),
                        filled($requirements['destination'] ?? null) ? 'Delivery destination: '.$requirements['destination'] : null,
                        filled($requirements['preferred_delivery_date'] ?? null) ? 'Preferred delivery: '.$requirements['preferred_delivery_date'] : null,
                        filled($requirements['packaging'] ?? null) ? 'Packaging: '.$requirements['packaging'] : null,
                        $requirements['notes'] ?? null,
                    ])->filter();

                    return $parts->count() > 1 ? $parts->implode("\n") : null;
                })->filter()->implode("\n\n");
                $order = Order::query()->create([
                    'order_reference' => 'COF-'.strtoupper((string) Str::ulid()),
                    'payment_id' => $payment->id,
                    'buyer_id' => $buyer->id,
                    'seller_id' => (int) $sellerId,
                    'status' => 'pending',
                    'currency' => $currency,
                    'subtotal' => $sellerSubtotal,
                    'delivery_cost' => null,
                    'other_charges' => null,
                    'total_amount' => $sellerSubtotal,
                    'payment_status' => 'confirmed',
                    'payment_terms' => 'Simulated card payment confirmed; seller settlement is scheduled 24 hours after payment confirmation.',
                    'delivery_address' => $destinations->count() === 1 ? $destinations->first() : null,
                    'buyer_notes' => $commercialNotes ?: null,
                ]);

                foreach ($sellerLines as $line) {
                    /** @var Market $market */
                    $market = $line['market'];
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'market_id' => $market->id,
                        'lot_id' => $market->lot_id,
                        'quantity' => $line['quantity'],
                        'unit' => $market->unit ?: 'kg',
                        'unit_price' => $line['unit_price'],
                        'price_basis' => data_get($market->metadata, 'pricing_basis') ?: $market->pricing_type,
                        'subtotal' => $line['subtotal'],
                    ]);

                    $market->forceFill([
                        'available_quantity' => WeightMath::fromHundredths($line['available'] - WeightMath::toHundredths($line['quantity'])),
                        'reserved_quantity' => WeightMath::fromHundredths($line['reserved'] + WeightMath::toHundredths($line['quantity'])),
                    ])->save();
                    $line['cart_item']->update(['status' => CartItem::STATUS_ORDERED]);
                }

                SellerSettlement::query()->create([
                    'reference' => 'DST-'.strtoupper((string) Str::ulid()),
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'seller_id' => (int) $sellerId,
                    'amount' => $sellerSubtotal,
                    'currency' => $currency,
                    'payment_confirmed_at' => $confirmedAt,
                    'scheduled_at' => $confirmedAt->copy()->addHours(24),
                    'status' => 'scheduled',
                    'is_demo' => true,
                ]);

                $orders[] = $order;
            }

            return $payment->load(['orders.seller', 'orders.items.market.lot', 'settlements']);
        }, 3);
    }

    /** Release a pending coffee order's reservation when a party cancels it. */
    public function cancelCoffeeOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            // Settlement processing uses the same lock order: settlement,
            // then order, followed by order items and listings.
            $settlement = SellerSettlement::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only a pending coffee order can be cancelled.']);
            }
            if ($settlement?->status === 'completed') {
                throw ValidationException::withMessages(['status' => 'This order cannot be cancelled because its seller settlement has already completed.']);
            }
            if ($settlement?->status === 'processing') {
                throw ValidationException::withMessages(['status' => 'This order cannot be cancelled while its seller settlement is processing.']);
            }

            $items = $lockedOrder->items()->lockForUpdate()->get();
            foreach ($items as $item) {
                $market = Market::query()->lockForUpdate()->findOrFail($item->market_id);
                $reserved = WeightMath::toHundredths($market->reserved_quantity ?? 0);
                $available = WeightMath::toHundredths($market->available_quantity ?? 0);
                $quantity = WeightMath::toHundredths($item->quantity);
                if ($reserved < $quantity || $available + $reserved > WeightMath::toHundredths($market->quantity)) {
                    throw ValidationException::withMessages(['status' => 'The listing reservation no longer reconciles with this order. Contact support before cancelling.']);
                }

                $market->forceFill([
                    'available_quantity' => WeightMath::fromHundredths($available + $quantity),
                    'reserved_quantity' => WeightMath::fromHundredths($reserved - $quantity),
                ])->save();
            }

            $lockedOrder->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            if ($settlement?->status === 'scheduled') {
                $settlement->forceFill([
                    'status' => 'failed',
                    'failure_reason' => 'The seller order was cancelled before simulated settlement.',
                ])->save();
            }

            return $lockedOrder->refresh();
        }, 3);
    }

    private function placeItemOrder(User $buyer, CartItem $item, string $paymentMethod, array $delivery, ?array $card): Order
    {
        $cartable = $item->cartable()->lockForUpdate()->first();

        if (! $cartable) {
            throw ValidationException::withMessages([
                'cart' => 'One of the items in your cart is no longer available for purchase.',
            ]);
        }

        $listing = $this->listingDetails($cartable);

        if (! $listing['seller_id']) {
            throw ValidationException::withMessages([
                'cart' => "\"{$listing['name']}\" has no seller on record and can't be purchased.",
            ]);
        }

        if ($item->quantity > $listing['available_quantity']) {
            throw ValidationException::withMessages([
                'cart' => "Only {$listing['available_quantity']} {$listing['unit']} of \"{$listing['name']}\" is left in stock.",
            ]);
        }

        $order = Order::query()->create([
            'order_number' => $this->orders->generateOrderNumber(),
            'type' => 'request',
            'buyer_id' => $buyer->id,
            'seller_id' => $listing['seller_id'],
            'crop_type' => $listing['crop_type'],
            'variety' => $listing['variety'],
            'grade' => $listing['grade'],
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'total_amount' => round($item->quantity * $item->unit_price, 2),
            'currency' => 'USD',
            'payment_method' => $paymentMethod,
            'notes' => $this->buildNotes($delivery, $paymentMethod, $card),
            'status' => 'confirmed',
        ]);

        if ($paymentMethod === 'wallet') {
            $this->wallets->ensureForUser($buyer->id);
            $this->wallets->ensureForUser($listing['seller_id']);
            $this->escrow->holdAndRelease($order, $buyer->id);
        }

        $this->decrementStock($cartable, $item->quantity);

        $item->update(['status' => CartItem::STATUS_ORDERED]);

        return $order;
    }

    /**
     * Normalize the fields CheckoutService needs from whatever purchasable
     * model a cart item points to, so placeItemOrder() doesn't have to
     * branch on type more than once.
     *
     * @return array{seller_id: ?int, name: string, crop_type: string, variety: ?string, grade: ?string, available_quantity: float, unit: string}
     */
    private function listingDetails(Market|AgriculturalInput $cartable): array
    {
        if ($cartable instanceof Market) {
            return [
                'seller_id' => $cartable->user_id,
                'name' => $cartable->title ?? $cartable->lot_code,
                'crop_type' => $cartable->type ?: 'Coffee',
                'variety' => $cartable->title ?? $cartable->lot_code,
                'grade' => $cartable->process,
                'available_quantity' => (float) $cartable->available_quantity,
                'unit' => $cartable->unit ?? 'kg',
            ];
        }

        return [
            'seller_id' => $cartable->user_id,
            'name' => $cartable->name,
            'crop_type' => 'agricultural_input:'.$cartable->category,
            'variety' => $cartable->tag,
            'grade' => null,
            'available_quantity' => (float) $cartable->stock_quantity,
            'unit' => $cartable->unit,
        ];
    }

    /**
     * Deduct the purchased quantity from whichever model was bought. A
     * Market listing that hits zero is marked sold; an AgriculturalInput
     * simply runs low — its own "active"/"inactive" listing status is a
     * separate, admin-managed concern, not tied to stock depth.
     */
    private function decrementStock(Market|AgriculturalInput $cartable, int $quantity): void
    {
        if ($cartable instanceof Market) {
            $cartable->decrement('available_quantity', $quantity);

            if ($cartable->fresh()->available_quantity <= 0) {
                $cartable->update(['status' => 'sold']);
            }

            return;
        }

        $cartable->decrement('stock_quantity', $quantity);
    }

    /**
     * @param  array<string, mixed>  $delivery
     * @param  array<string, mixed>|null  $card
     */
    private function buildNotes(array $delivery, string $paymentMethod, ?array $card): string
    {
        $address = collect([
            $delivery['address_line1'] ?? null,
            $delivery['address_line2'] ?? null,
            $delivery['city'] ?? null,
            $delivery['state'] ?? null,
            $delivery['country'] ?? null,
            $delivery['postal_code'] ?? null,
        ])->filter()->implode(', ');

        $lines = [
            "Deliver to {$delivery['full_name']} ({$delivery['phone']}), {$address}.",
            $paymentMethod === 'wallet'
                ? 'Paid from wallet balance.'
                : "Paid by card ending {$card['last4']}.",
        ];

        if (! empty($delivery['delivery_notes'])) {
            $lines[] = "Note: {$delivery['delivery_notes']}";
        }

        return implode(' ', $lines);
    }
}
