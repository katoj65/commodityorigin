<?php

namespace App\Services;

use App\Models\AgriculturalInput;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\OrderItem;
use App\Models\Order;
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
     * Complete a coffee cart purchase by creating one pending order per
     * listing. The listing row is locked and its free quantity is moved to
     * reserved quantity in the same transaction as the order and item.
     * Payment is not captured here.
     *
     * @return array<int, Order>
     */
    public function placeCoffeeOrders(User $buyer): array
    {
        return DB::transaction(function () use ($buyer): array {
            $items = CartItem::query()
                ->where('user_id', $buyer->id)
                ->where('status', CartItem::STATUS_ACTIVE)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty or this purchase was already completed.']);
            }

            if ($items->contains(fn (CartItem $item) => $item->cartable_type !== Market::class)) {
                throw ValidationException::withMessages(['cart' => 'Complete coffee purchases separately from store items.']);
            }

            $orders = [];
            foreach ($items as $item) {
                $order = $this->placeCoffeeItemOrder($buyer, $item);
                $item->update(['status' => CartItem::STATUS_ORDERED]);
                $orders[] = $order;
            }

            return $orders;
        }, 3);
    }

    /** Release a pending coffee order's reservation when a party cancels it. */
    public function cancelCoffeeOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only a pending coffee order can be cancelled.']);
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

            return $lockedOrder->refresh();
        }, 3);
    }

    private function placeCoffeeItemOrder(User $buyer, CartItem $item): Order
    {
        $market = Market::query()->with('lot')->lockForUpdate()->find($item->cartable_id);
        if (! $market || ! $market->lot || (int) $market->lot_id !== (int) $item->physical_lot_id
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

        $unitPrice = (float) $market->price_per_unit;
        if ($unitPrice <= 0 || ! $market->currency) {
            throw ValidationException::withMessages(['cart' => "The listing {$market->lot_code} does not have valid current price terms."]);
        }

        $subtotal = round((float) $item->quantity * $unitPrice, 4);
        $reference = 'COF-'.strtoupper(substr(hash('sha256', $buyer->id.':'.$item->id), 0, 18));
        $existing = Order::query()->where('order_reference', $reference)->first();
        if ($existing) {
            return $existing;
        }

        $requirements = $item->requirements ?? [];
        $notes = collect([
            ! empty($requirements['packaging']) ? 'Packaging: '.$requirements['packaging'] : null,
            $requirements['notes'] ?? null,
        ])->filter()->implode("\n\n");

        $order = Order::query()->create([
            'order_reference' => $reference,
            'buyer_id' => $buyer->id,
            'seller_id' => $market->user_id,
            'status' => 'pending',
            'currency' => strtoupper((string) $market->currency),
            'subtotal' => $subtotal,
            'delivery_cost' => null,
            'other_charges' => null,
            'total_amount' => $subtotal,
            'payment_status' => 'pending',
            'payment_terms' => $market->payment_terms,
            'delivery_method' => $market->delivery_method,
            'delivery_address' => $requirements['destination'] ?? $market->delivery_location,
            'delivery_country' => null,
            'delivery_contact' => $buyer->telephone,
            'incoterm' => $requirements['incoterm'] ?? $market->incoterm,
            'expected_delivery_date' => $requirements['preferred_delivery_date'] ?? null,
            'buyer_notes' => $notes ?: null,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'market_id' => $market->id,
            'lot_id' => $market->lot_id,
            'quantity' => $item->quantity,
            'unit' => $market->unit ?: $item->unit ?: 'kg',
            'unit_price' => $unitPrice,
            'price_basis' => data_get($market->metadata, 'pricing_basis') ?: $market->pricing_type,
            'subtotal' => $subtotal,
        ]);

        $market->forceFill([
            'available_quantity' => WeightMath::fromHundredths($available - $quantity),
            'reserved_quantity' => WeightMath::fromHundredths($reserved + $quantity),
        ])->save();

        return $order->load(['buyer', 'seller', 'items.market.lot', 'items.lot']);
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
