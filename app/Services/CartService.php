<?php

namespace App\Services;

use App\Models\AgriculturalInput;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\User;
use App\Support\WeightMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Short type keys accepted from the frontend, mapped to the model
     * class each one points to. Keeping this whitelist here (rather than
     * accepting a raw class name from the client) is what lets the cart
     * stay polymorphic without turning `cartable_type` into an
     * attacker-controlled class-instantiation vector.
     *
     * @var array<string, class-string<Model>>
     */
    public const CARTABLE_TYPES = [
        'market' => Market::class,
        'agricultural_input' => AgriculturalInput::class,
    ];

    /**
     * Get a base query builder for cart items.
     */
    public function query(): Builder
    {
        return CartItem::query();
    }

    /**
     * Get every active item in a user's cart, with its purchasable model
     * (and that model's own seller/creator), newest first.
     *
     * @return Collection<int, CartItem>
     */
    public function forUser(int $userId): Collection
    {
        return $this->query()
            ->where('user_id', $userId)
            ->active()
            ->with(['cartable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Market::class => ['user', 'lot'],
                    AgriculturalInput::class => ['creator'],
                ]);
            }])
            ->latest()
            ->get();
    }

    /**
     * Count how many active items a user has in their cart, for the
     * header cart badge.
     */
    public function activeCountForUser(int $userId): int
    {
        return $this->query()
            ->where('user_id', $userId)
            ->active()
            ->count();
    }

    /**
     * Get the quantity a user already has in their cart for a given
     * purchasable item, or 0 if it isn't in their cart.
     */
    public function quantityFor(int $userId, string $cartableType, int $cartableId): float
    {
        return (float) ($this->query()
            ->where('user_id', $userId)
            ->where('cartable_type', $this->modelClassFor($cartableType))
            ->where('cartable_id', $cartableId)
            ->active()
            ->value('quantity') ?? 0);
    }

    /**
     * Add a purchasable item to a user's cart, or increase its quantity if
     * it's already there.
     */
    public function addItem(int $userId, string $cartableType, int $cartableId, int|float $quantity = 1, array $requirements = [], ?string $submissionToken = null): CartItem
    {
        $modelClass = $this->modelClassFor($cartableType);
        return DB::transaction(function () use ($userId, $cartableType, $cartableId, $quantity, $requirements, $submissionToken, $modelClass): CartItem {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            if ($submissionToken) {
                $existingSubmission = CartItem::query()->where('add_submission_token', $submissionToken)->first();
                if ($existingSubmission) {
                    if ((int) $existingSubmission->user_id !== $userId) {
                        throw ValidationException::withMessages(['submission_token' => 'This cart submission token is already in use. Refresh the purchase page and try again.']);
                    }
                    if ($existingSubmission->cartable_type !== $modelClass || (int) $existingSubmission->cartable_id !== $cartableId) {
                        throw ValidationException::withMessages(['submission_token' => 'This cart submission token has already been used for another listing. Refresh the purchase page and try again.']);
                    }
                    return $existingSubmission;
                }
            }
            $cartable = $modelClass::query()->when($modelClass === Market::class, fn ($query) => $query->with('lot'))->lockForUpdate()->findOrFail($cartableId);
            $item = $this->query()->where('user_id', $userId)->where('cartable_type', $modelClass)
                ->where('cartable_id', $cartable->id)->active()->lockForUpdate()->first();

            if ($cartable instanceof Market) {
                $newQuantity = (float) $quantity + (float) ($item?->quantity ?? 0);
                $this->validateCoffeeListing($cartable, $userId, $newQuantity);
                $attributes = [
                    'market_id' => $cartable->id,
                    'physical_lot_id' => $cartable->lot_id,
                    'unit' => strtolower((string) $cartable->unit),
                    'currency' => $cartable->currency,
                    'unit_price' => $cartable->price_per_unit,
                    'requirements' => $requirements ?: ($item?->requirements ?? []),
                    'listing_snapshot' => $this->coffeeListingSnapshot($cartable),
                    'quantity' => $newQuantity,
                    'add_submission_token' => $submissionToken ?: $item?->add_submission_token,
                ];
            } else {
                $attributes = ['quantity' => (float) $quantity + (float) ($item?->quantity ?? 0)];
            }

            if ($item) {
                $item->update($attributes);

                return $item->refresh();
            }

            return CartItem::query()->create([
                'user_id' => $userId,
                'cartable_id' => $cartable->id,
                'cartable_type' => $modelClass,
                'status' => CartItem::STATUS_ACTIVE,
                'unit_price' => $this->unitPriceFor($cartable),
                'add_submission_token' => $submissionToken,
                ...$attributes,
            ]);
        });
    }

    /**
     * Set a cart item's quantity. Only the item's owner may update it.
     */
    public function updateQuantity(int $userId, CartItem $item, int|float $quantity): CartItem
    {
        abort_unless($item->user_id === $userId, 403);
        abort_unless($item->status === CartItem::STATUS_ACTIVE, 403);

        return DB::transaction(function () use ($userId, $item, $quantity): CartItem {
            if ($item->cartable_type === Market::class) {
                $market = Market::query()->with('lot')->lockForUpdate()->find($item->cartable_id);
                if (! $market) {
                    throw ValidationException::withMessages(['quantity' => 'This coffee listing is no longer available. Remove it from your cart.']);
                }
                $this->validateCoffeeListing($market, $userId, (float) $quantity);
            }

            $item->update(['quantity' => $quantity]);

            return $item->refresh();
        });
    }

    /**
     * Remove an item from a cart. Only the item's owner may remove it.
     */
    public function removeItem(int $userId, CartItem $item): void
    {
        abort_unless($item->user_id === $userId, 403);
        abort_unless($item->status === CartItem::STATUS_ACTIVE, 403);

        $item->delete();
    }

    public function clearForUser(int $userId): void
    {
        $this->query()->where('user_id', $userId)->active()->delete();
    }

    /** Validate current physical listing eligibility and reservation-aware availability. */
    public function validateCoffeeListing(Market $market, int $buyerId, float $quantity): void
    {
        $lot = $market->lot;
        $available = app(MarketService::class)->availableListingQuantity($market);
        $minimum = (float) ($market->minimum_order_quantity ?? 0);
        $supportedUnit = in_array(strtolower((string) $market->unit), ['kg', 'mt', 'bag', 'bags'], true);
        $validPrecision = abs($quantity * 100 - round($quantity * 100)) < 0.000001;

        if ($market->status !== 'live' || ! $market->is_public || ! $lot || (int) $lot->user_id !== (int) $market->user_id
            || (int) $market->user_id === $buyerId || ! $supportedUnit || ! $validPrecision || $quantity < $minimum || $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'This coffee listing is unavailable or the quantity is outside its current order limits. Review availability and minimum order, then try again.',
            ]);
        }
    }

    /**
     * Resolve a short, client-facing type key to its model class.
     *
     * @return class-string<Model>
     */
    public function modelClassFor(string $type): string
    {
        return self::CARTABLE_TYPES[$type] ?? abort(422, 'Unsupported cart item type.');
    }

    /**
     * The per-unit price to lock in when a purchasable item is first added
     * to the cart — each model prices itself differently (coffee lots by
     * the kg, store inputs by their own unit).
     */
    private function unitPriceFor(Model $cartable): float
    {
        return (float) ($cartable instanceof Market ? $cartable->price_per_unit : $cartable->price);
    }

    /** @return array<string, mixed> */
    private function coffeeListingSnapshot(Market $market): array
    {
        return [
            'listing_id' => (int) $market->id,
            'listing_reference' => $market->lot_code ?: 'Listing #'.$market->id,
            'physical_lot_id' => $market->lot_id ? (int) $market->lot_id : null,
            'physical_lot_reference' => $market->lot?->lot_number,
            'coffee_type' => $market->type,
            'grade' => $market->lot?->grade,
            'origin' => $market->origin ?: $market->lot?->origin,
            'processing_method' => $market->process ?: $market->lot?->process,
            'seller_id' => $market->user_id ? (int) $market->user_id : null,
            'unit_price' => $market->price_per_unit,
            'currency' => $market->currency,
        ];
    }
}
