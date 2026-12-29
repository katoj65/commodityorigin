<?php

namespace App\Services;

use App\Models\AgriculturalInput;
use App\Models\CartAddRequestReceipt;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\User;
use App\Support\WeightMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(private readonly MarketService $markets)
    {
    }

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
        if ($submissionToken !== null) {
            $result = $this->addItemWithReceipt($userId, $cartableType, $cartableId, $quantity, $requirements, $submissionToken);
            if ($result['item'] === null) {
                throw ValidationException::withMessages(['submission_token' => 'This add-to-cart request already completed. Check your cart before starting a new request.']);
            }

            return $result['item'];
        }

        return DB::transaction(function () use ($userId, $cartableType, $cartableId, $quantity, $requirements, $modelClass): CartItem {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

            return $this->writeCartItem($userId, $cartableType, $cartableId, $quantity, $requirements, null, $modelClass);
        });
    }

    /**
     * Atomically add to the existing cart and save a durable idempotency receipt.
     * The saved response remains authoritative if the cart item is later changed or removed.
     *
     * @return array{item: CartItem|null, response: array<string, mixed>, replayed: bool}
     */
    public function addItemWithReceipt(int $userId, string $cartableType, int $cartableId, int|float $quantity, array $requirements, string $requestToken): array
    {
        $modelClass = $this->modelClassFor($cartableType);
        $payloadHash = $this->cartAddPayloadHash($cartableType, $cartableId, $quantity, $requirements);

        try {
            return DB::transaction(function () use ($userId, $cartableType, $cartableId, $quantity, $requirements, $requestToken, $modelClass, $payloadHash): array {
                User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

                $receipt = CartAddRequestReceipt::query()->where('request_token', $requestToken)->lockForUpdate()->first();
                if ($receipt) {
                    $this->assertReceiptMatches($receipt, $userId, $cartableType, $cartableId, $payloadHash);

                    return [
                        'item' => $receipt->cartItem,
                        'response' => $receipt->response_payload,
                        'replayed' => true,
                    ];
                }

                // Old cart-item tokens have no payload fingerprint. Refuse to
                // guess their original payload during a rolling deployment.
                if (CartItem::query()->where('add_submission_token', $requestToken)->exists()) {
                    throw ValidationException::withMessages([
                        'submission_token' => 'This request token predates durable tracking. Check your cart and start a new request.',
                    ]);
                }

                $item = $this->writeCartItem($userId, $cartableType, $cartableId, $quantity, $requirements, $requestToken, $modelClass);
                $response = $this->cartAddResponse($item, $quantity, $userId);

                CartAddRequestReceipt::query()->create([
                    'request_token' => $requestToken,
                    'user_id' => $userId,
                    'cartable_type' => $cartableType,
                    'cartable_id' => $cartableId,
                    'cart_item_id' => $item->id,
                    'quantity' => $quantity,
                    'payload_hash' => $payloadHash,
                    'response_payload' => $response,
                ]);

                return ['item' => $item, 'response' => $response, 'replayed' => false];
            });
        } catch (QueryException $exception) {
            // A different user can race on the same globally unique token.
            // The losing transaction has rolled back; resolve only from the
            // committed receipt and reject any mismatched payload or owner.
            $receipt = CartAddRequestReceipt::query()->where('request_token', $requestToken)->first();
            if (! $receipt) {
                throw $exception;
            }

            $this->assertReceiptMatches($receipt, $userId, $cartableType, $cartableId, $payloadHash);

            return [
                'item' => $receipt->cartItem,
                'response' => $receipt->response_payload,
                'replayed' => true,
            ];
        }
    }

    private function writeCartItem(int $userId, string $cartableType, int $cartableId, int|float $quantity, array $requirements, ?string $submissionToken, string $modelClass): CartItem
    {
        $cartable = $modelClass::query()
            ->when($modelClass === Market::class, fn ($query) => $query->with('lot'))
            ->lockForUpdate()
            ->findOrFail($cartableId);
        if ($cartable instanceof Market && $cartable->lot_id !== null) {
            $cartable->setRelation('lot', $cartable->lot()->lockForUpdate()->first());
        }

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
    }

    /** @return array<string, mixed> */
    private function cartAddResponse(CartItem $item, int|float $submittedQuantity, int $userId): array
    {
        $item->load('cartable');
        $market = $item->cartable instanceof Market ? $item->cartable : null;
        $unit = $item->unit ?: $market?->unit;
        $price = (float) $item->unit_price;
        $currency = $item->currency ?: $market?->currency;

        return [
            'message' => $market ? 'The listing is in your cart.' : 'The item is in your cart.',
            'submitted_quantity' => (float) $submittedQuantity,
            'accepted_quantity' => (float) $item->quantity,
            'item' => [
                'id' => (int) $item->id,
                'cartable_type' => $market ? 'market' : 'agricultural_input',
                'cartable_id' => (int) $item->cartable_id,
                'quantity' => (float) $item->quantity,
                'unit' => $unit,
                'unit_price' => $price,
                'currency' => $currency,
                'line_total' => round((float) $item->quantity * $price, 2),
            ],
            'listing' => $market ? [
                'id' => (int) $market->id,
                'reference' => $market->lot_code ?: 'Listing '.$market->id,
                'name' => $market->title,
                'quantity' => (float) $item->quantity,
                'unit' => $unit,
                'price' => $price,
                'currency' => $currency,
            ] : null,
            'cart' => ['item_count' => $this->activeCountForUser($userId)],
        ];
    }

    private function assertReceiptMatches(CartAddRequestReceipt $receipt, int $userId, string $cartableType, int $cartableId, string $payloadHash): void
    {
        if ((int) $receipt->user_id !== $userId
            || $receipt->cartable_type !== $cartableType
            || (int) $receipt->cartable_id !== $cartableId
            || ! hash_equals((string) $receipt->payload_hash, $payloadHash)) {
            throw ValidationException::withMessages([
                'submission_token' => 'This request token was already used for a different buyer, listing, quantity, or cart payload. Start a new request.',
            ]);
        }
    }

    private function cartAddPayloadHash(string $cartableType, int $cartableId, int|float $quantity, array $requirements): string
    {
        return hash('sha256', json_encode([
            'cartable_type' => $cartableType,
            'cartable_id' => $cartableId,
            'quantity' => number_format((float) $quantity, 2, '.', ''),
            'requirements' => $this->sortPayload($requirements),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function sortPayload(array $payload): array
    {
        foreach ($payload as &$value) {
            if (is_array($value)) {
                $value = $this->sortPayload($value);
            }
        }
        unset($value);

        if (! array_is_list($payload)) {
            ksort($payload);
        }

        return $payload;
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

    /** Validate that a current, publicly discoverable coffee listing can be added to the cart. */
    public function validateCoffeeListing(Market $market, int $buyerId, float $quantity): void
    {
        $validPrecision = abs($quantity * 100 - round($quantity * 100)) < 0.000001;
        $available = $this->markets->availableListingQuantity($market);
        $minimum = (float) ($market->minimum_order_quantity ?? 0);

        if ((int) $market->user_id === $buyerId) {
            throw ValidationException::withMessages(['quantity' => 'You cannot add your own listing to the cart.']);
        }

        if (! Market::query()->publiclyDiscoverable()->whereKey($market->id)->exists()) {
            throw ValidationException::withMessages(['quantity' => 'This listing is no longer publicly available. Refresh the chat results and try again.']);
        }

        if ($available <= 0) {
            throw ValidationException::withMessages(['quantity' => 'This listing has no available stock.']);
        }

        if ($quantity < $minimum) {
            throw ValidationException::withMessages(['quantity' => "Choose at least {$minimum} {$market->unit} for this listing."]);
        }

        if ($quantity > $available) {
            throw ValidationException::withMessages(['quantity' => "Only {$available} {$market->unit} are currently available."]);
        }

        if ($quantity <= 0 || ! $validPrecision) {
            throw ValidationException::withMessages([
                'quantity' => 'Enter a positive quantity with no more than two decimal places.',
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
