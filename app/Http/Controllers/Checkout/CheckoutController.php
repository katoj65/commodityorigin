<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\OrderResource;
use App\Models\CartItem;
use App\Models\Market;
use App\Models\LotRequest;
use App\Services\BuyerRequestWorkflowService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\NotificationService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
        private readonly WalletService $wallets,
        private readonly OrderService $orders,
        private readonly BuyerRequestWorkflowService $buyerRequests,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Display the current user's cart.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Checkout/CartPage', [
            'items' => CartItemResource::collection(
                $this->cart->forUser($request->user()->id),
            )->resolve(),
        ]);
    }

    /**
     * Add a purchasable item (a coffee Market listing or an agricultural
     * input) to the current user's cart, or increase its quantity if it's
     * already there.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $marketItem = $request->input('cartable_type') === 'market';
        $validated = $request->validate([
            'cartable_type' => ['required', 'string', Rule::in(array_keys(CartService::CARTABLE_TYPES))],
            'cartable_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) use ($request) {
                    $modelClass = CartService::CARTABLE_TYPES[$request->input('cartable_type')] ?? null;

                    if ($modelClass && ! $modelClass::query()->whereKey($value)->exists()) {
                        $fail('The selected item could not be found.');
                    }
                },
            ],
            'quantity' => $marketItem
                ? ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2']
                : ['nullable', 'integer', 'min:1', 'max:1000'],
            'submission_token' => ['nullable', 'uuid'],
            'requirements' => ['nullable', 'array'],
            'requirements.crop_type' => ['nullable', 'string', 'max:100', Rule::exists('crop_variety_metadata', 'name')->where('is_active', true)],
            'requirements.variety' => ['nullable', 'string', 'max:255'],
            'requirements.grade' => ['nullable', 'string', 'max:100'],
            'requirements.screen_size' => ['nullable', 'string', 'max:100'],
            'requirements.quality_specifications' => ['nullable', 'string', 'max:2000'],
            'requirements.processing_method' => ['nullable', 'string', 'max:100'],
            'requirements.origin' => ['nullable', 'string', 'max:255'],
            'requirements.incoterm' => ['nullable', 'string', 'max:32'],
            'requirements.target_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'requirements.currency' => ['nullable', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'requirements.destination' => ['nullable', 'string', 'max:255'],
            'requirements.preferred_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'requirements.packaging' => ['nullable', 'string', 'max:255'],
            'requirements.notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $receiptResult = null;
        if (filled($validated['submission_token'] ?? null)) {
            $receiptResult = $this->cart->addItemWithReceipt(
                $request->user()->id,
                $validated['cartable_type'],
                $validated['cartable_id'],
                $validated['quantity'] ?? 1,
                $validated['requirements'] ?? [],
                $validated['submission_token'],
            );
            $item = $receiptResult['item'];
        } else {
            $item = $this->cart->addItem(
                $request->user()->id,
                $validated['cartable_type'],
                $validated['cartable_id'],
                $validated['quantity'] ?? 1,
                $validated['requirements'] ?? [],
            );
        }

        if ($request->expectsJson()) {
            if ($receiptResult !== null) {
                return response()->json([
                    ...$receiptResult['response'],
                    'cart' => [
                        ...$receiptResult['response']['cart'],
                        'url' => route('checkout.index'),
                    ],
                    'idempotent_replay' => $receiptResult['replayed'],
                ]);
            }

            $item->load('cartable');
            $market = $item->cartable instanceof Market ? $item->cartable : null;

            return response()->json([
                'message' => $market
                    ? 'The listing is in your cart.'
                    : 'The item is in your cart.',
                'submitted_quantity' => (float) ($validated['quantity'] ?? 1),
                'accepted_quantity' => (float) $item->quantity,
                'item' => [
                    'id' => (int) $item->id,
                    'cartable_type' => $market ? 'market' : 'agricultural_input',
                    'cartable_id' => (int) $item->cartable_id,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit ?: $market?->unit,
                    'unit_price' => (float) $item->unit_price,
                    'currency' => $item->currency ?: $market?->currency,
                    'line_total' => round((float) $item->quantity * (float) $item->unit_price, 2),
                ],
                'listing' => $market ? [
                    'id' => (int) $market->id,
                    'reference' => $market->lot_code ?: 'Listing '.$market->id,
                    'name' => $market->title,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit ?: $market->unit,
                    'price' => (float) $item->unit_price,
                    'currency' => $item->currency ?: $market->currency,
                ] : null,
                'cart' => [
                    'item_count' => $this->cart->activeCountForUser($request->user()->id),
                    'url' => route('checkout.index'),
                ],
            ]);
        }

        if ($item?->lot_request_id) {
            return redirect()->route('buyer-requests.show', $item->lot_request_id)
                ->with('info', 'This purchase request was already submitted.');
        }

        return redirect()->route('checkout.index')->with('success', 'Coffee listing added to your cart.');
    }

    /**
     * Update a cart item's quantity. Owner only.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $marketItem = $cartItem->cartable_type === Market::class;
        $validated = $request->validate(['quantity' => $marketItem
            ? ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2']
            : ['required', 'integer', 'min:1', 'max:1000']]);

        $this->cart->updateQuantity($request->user()->id, $cartItem, $validated['quantity']);

        return back()->with('success', 'Cart updated.');
    }

    /**
     * Remove an item from the cart. Owner only.
     */
    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->cart->removeItem($request->user()->id, $cartItem);

        return back()->with('success', 'Removed from cart.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->cart->clearForUser((int) $request->user()->id);

        return back()->with('success', 'Your active cart items were cleared.');
    }

    /**
     * Display the checkout page — delivery and payment details for the
     * items currently in the cart. Redirects back to the cart if it's
     * empty, since there's nothing to check out.
     */
    public function confirmation(Request $request): Response|RedirectResponse
    {
        $userId = $request->user()->id;
        $items = $this->cart->forUser($userId);

        if ($items->isEmpty()) {
            return redirect()->route('checkout.index')->with('error', 'Your cart is empty.');
        }

        foreach ($items as $item) {
            if ($item->cartable_type === Market::class) {
                if (! $item->cartable instanceof Market || (int) $item->cartable->lot_id !== (int) $item->physical_lot_id
                    || (int) ($item->listing_snapshot['seller_id'] ?? 0) !== (int) $item->cartable->user_id) {
                    return redirect()->route('checkout.index')->with('error', 'A listing or linked physical lot changed. Remove it or return to the Buy page before continuing.');
                }
                try {
                    $this->cart->validateCoffeeListing($item->cartable, $userId, (float) $item->quantity);
                } catch (ValidationException $exception) {
                    return redirect()->route('checkout.index')->with('error', 'Availability or minimum order changed. Correct this item in your cart before checkout.');
                }
            }
        }

        $coffeeItems = $items->filter(fn (CartItem $item) => $item->cartable_type === Market::class);
        if ($coffeeItems->isNotEmpty()) {
            if ($coffeeItems->count() !== $items->count()) {
                return redirect()->route('checkout.index')->with('error', 'Complete coffee purchase requests separately from store items.');
            }
            return Inertia::render('Checkout/CoffeePreparation', [
                'items' => CartItemResource::collection($items)->resolve(),
                'paymentStatus' => 'pending',
                'paymentAvailable' => false,
            ]);
        }

        $profile = $request->user()->profile;

        return Inertia::render('Checkout/Confirmation', [
            'items' => CartItemResource::collection($items)->resolve(),
            'walletBalance' => (float) ($this->wallets->forUser($userId)?->availableBalance() ?? 0),
            'deliveryDefaults' => [
                'full_name' => $request->user()->name,
                'phone' => $request->user()->telephone,
                'address_line1' => $profile?->address_line_1,
                'address_line2' => $profile?->address_line_2,
                'city' => $profile?->city,
                'state' => $profile?->state,
                'country' => $profile?->country,
                'postal_code' => $profile?->postal_code,
            ],
        ]);
    }

    /**
     * Place an order for every item in the cart, paid either from the
     * buyer's wallet or by card.
     */
    public function placeOrder(Request $request): RedirectResponse
    {
        $items = $this->cart->forUser($request->user()->id);
        if ($items->isEmpty()) {
            $orderReferences = CartItem::query()
                ->where('user_id', $request->user()->id)
                ->where('status', CartItem::STATUS_ORDERED)
                ->latest('updated_at')
                ->limit(10)
                ->pluck('id')
                ->map(fn ($id) => 'COF-'.strtoupper(substr(hash('sha256', $request->user()->id.':'.$id), 0, 18)))
                ->all();
            $existingOrderIds = $orderReferences === [] ? [] : $this->orders->query()
                ->where('buyer_id', $request->user()->id)
                ->whereIn('order_reference', $orderReferences)
                ->orderByDesc('id')
                ->pluck('id')
                ->all();

            if ($existingOrderIds !== []) {
                return redirect()->route('checkout.orderConfirmed', ['orders' => $existingOrderIds])
                    ->with('info', 'Your cart purchase was already completed.');
            }
        }
        if ($items->contains(fn (CartItem $item) => $item->cartable_type === Market::class)) {
            $request->validate(['confirm_terms' => ['required', 'accepted']]);
            $orders = $this->checkout->placeCoffeeOrders($request->user());
            $ids = collect($orders)->pluck('id')->all();
            foreach ($orders as $order) {
                $this->notifications->notifyOnce(
                    userId: (int) $order->seller_id,
                    type: 'order.created',
                    category: 'orders',
                    title: 'New coffee order',
                    body: 'Order '.$order->order_reference.' is waiting for your response.',
                    priority: 'normal',
                    actionUrl: route('orders.show', $order),
                    icon: 'shopping-cart',
                    data: ['order_id' => $order->id, 'order_reference' => $order->order_reference],
                    source: $order,
                );
            }

            return redirect()->route('checkout.orderConfirmed', ['orders' => $ids])
                ->with('success', count($orders).' coffee '.(count($orders) === 1 ? 'order was' : 'orders were').' created. Payment is pending and no payment has been taken.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['wallet', 'card'])],
            'delivery' => ['required', 'array'],
            'delivery.full_name' => ['required', 'string', 'max:255'],
            'delivery.phone' => ['required', 'string', 'max:30'],
            'delivery.address_line1' => ['required', 'string', 'max:255'],
            'delivery.address_line2' => ['nullable', 'string', 'max:255'],
            'delivery.city' => ['required', 'string', 'max:120'],
            'delivery.state' => ['nullable', 'string', 'max:120'],
            'delivery.country' => ['required', 'string', 'max:120'],
            'delivery.postal_code' => ['required', 'string', 'max:20'],
            'delivery.delivery_notes' => ['nullable', 'string', 'max:500'],
            'card' => ['required_if:payment_method,card', 'nullable', 'array'],
            'card.holder' => ['required_if:payment_method,card', 'nullable', 'string', 'max:255'],
            'card.last4' => ['required_if:payment_method,card', 'nullable', 'digits:4'],
            'card.brand' => ['nullable', 'string', 'max:30'],
            'card.expiry' => ['required_if:payment_method,card', 'nullable', 'string', 'max:5'],
        ]);

        $purchase = $this->checkout->placeOrder(
            $request->user(),
            $validated['payment_method'],
            $validated['delivery'],
            $validated['card'] ?? null,
        );

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Order placed successfully.');
    }

    /** Convert coffee cart lines to listing-specific requests through the existing RFQ workflow. */
    public function submitCoffeeRequests(Request $request): RedirectResponse
    {
        $request->validate(['confirm_terms' => ['required', 'accepted']]);
        $items = $this->cart->forUser($request->user()->id);
        if ($items->isEmpty()) {
            $existing = CartItem::query()->where('user_id', $request->user()->id)
                ->where('status', CartItem::STATUS_REQUEST_SUBMITTED)->whereNotNull('lot_request_id')->latest()->first();
            if ($existing) {
                return redirect()->route('buyer-requests.show', $existing->lot_request_id)
                    ->with('info', 'These purchase requests were already submitted.');
            }
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }
        if ($items->contains(fn (CartItem $item) => $item->cartable_type !== Market::class)) {
            throw ValidationException::withMessages(['cart' => 'Your cart must contain only coffee listings to prepare these purchase requests.']);
        }

        foreach ($items as $item) {
            $market = $item->cartable;
            if (! $market instanceof Market || (int) $market->lot_id !== (int) $item->physical_lot_id
                || (int) ($item->listing_snapshot['seller_id'] ?? 0) !== (int) $market->user_id) {
                throw ValidationException::withMessages(['cart' => 'A coffee listing or its linked physical lot changed. Review your cart before continuing.']);
            }
            $this->cart->validateCoffeeListing($market, (int) $request->user()->id, (float) $item->quantity);
        }

        $submitted = [];
        foreach ($items as $item) {
            if ($item->lot_request_id) {
                $submitted[] = (int) $item->lot_request_id;
                continue;
            }

            if (! $item->submission_token) {
                $item->update(['submission_token' => (string) Str::uuid()]);
                $item->refresh();
            }

            /** @var Market $market */
            $market = $item->cartable;
            $details = $item->requirements ?? [];
            $notes = collect([
                $details['notes'] ?? null,
                ! empty($details['packaging']) ? 'Packaging requirements: '.$details['packaging'] : null,
            ])->filter()->implode("\n\n");

            $lotRequest = $this->buyerRequests->publish([
                'submission_token' => $item->submission_token,
                'market_id' => $market->id,
                'crop_type' => ($details['crop_type'] ?? null) ?: ($market->type ?: 'Coffee'),
                'variety' => $details['variety'] ?? $market->lot?->variety,
                'grade' => $details['grade'] ?? $market->lot?->grade,
                'screen_size' => $details['screen_size'] ?? $market->lot?->screen,
                'quality_specifications' => $details['quality_specifications'] ?? null,
                'processing_method' => $details['processing_method'] ?? ($market->process ?: $market->lot?->process),
                'origin' => $details['origin'] ?? ($market->origin ?: $market->lot?->origin),
                'incoterm' => $details['incoterm'] ?? $market->incoterm,
                'quantity' => $item->quantity,
                'unit' => $item->unit ?: $market->unit,
                'target_price' => ($details['target_price'] ?? null) ?: null,
                'currency' => $details['currency'] ?? $market->currency,
                'destination' => $details['destination'] ?? $market->delivery_location,
                'preferred_delivery_date' => $details['preferred_delivery_date'] ?? null,
                'notes' => $notes ?: null,
            ], $request->user());

            $item->update([
                'lot_request_id' => $lotRequest->id,
                'market_id' => null,
                'status' => CartItem::STATUS_REQUEST_SUBMITTED,
            ]);
            $submitted[] = (int) $lotRequest->id;
        }

        if (count($submitted) === 1) {
            return redirect()->route('buyer-requests.show', LotRequest::query()->findOrFail($submitted[0]))
                ->with('success', 'Purchase request sent to the seller. Payment remains pending until terms and agreement are complete.');
        }

        return redirect()->route('buyer-requests.index')
            ->with('success', count($submitted).' purchase requests sent to the listing sellers. Payment remains pending until terms and agreement are complete.');
    }

    /**
     * Display the post-checkout confirmation page for the orders just
     * placed. Orders are looked up by ID (scoped to the current buyer) so
     * the page survives a refresh instead of relying on flashed session
     * data that would vanish after one request.
     */
    public function orderConfirmed(Request $request): Response|RedirectResponse
    {
        $ids = collect((array) $request->query('orders', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->all();

        $orders = $this->orders->forBuyerAndIds($request->user()->id, $ids);

        if ($orders->isEmpty()) {
            return redirect()->route('orders.index');
        }

        return Inertia::render('Checkout/OrderConfirmed', [
            'orders' => OrderResource::collection($orders)->resolve(),
        ]);
    }
}
