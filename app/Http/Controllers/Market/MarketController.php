<?php

namespace App\Http\Controllers\Market;

use App\Helpers\ImageUploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\ExchangeRateResource;
use App\Http\Resources\ForecastResource;
use App\Http\Resources\CountryResource;
use App\Http\Resources\MarketListingResource;
use App\Http\Resources\OrderResource;
use App\Models\Market;
use App\Models\MarketImage;
use App\Models\CropVarietyMetadata;
use App\Services\BuyService;
use App\Services\CartService;
use App\Services\CountryService;
use App\Services\ExchangeRateService;
use App\Services\ForecastService;
use App\Services\MarketImageService;
use App\Services\MarketService;
use App\Services\OrderService;
use App\Support\WeightMath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MarketController extends Controller
{
    public function __construct(
        private readonly MarketService $market,
        private readonly ExchangeRateService $exchangeRates,
        private readonly BuyService $buy,
        private readonly OrderService $orders,
        private readonly ForecastService $forecasts,
        private readonly CountryService $countries,
        private readonly MarketImageService $marketImages,
        private readonly CartService $cart,
    ) {
    }

    /**
     * Display the market directory.
     */
    public function index(Request $request): Response
    {
        $canCreateBuyerRequest = $request->user()->isAdmin();

        return Inertia::render('Market/MarketListings', [
            'markets' => $this->market->marketPageListing(),
            'featuredLots' => $this->market->featuredListing(),
            'analysis' => $this->market->marketAnalysis(),
            'canCreateBuyerRequest' => $canCreateBuyerRequest,
            'buyerRequestOptions' => $canCreateBuyerRequest ? [
                'coffeeTypes' => CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
            ] : [],
        ]);
    }

    /**
     * Display the commercial price build-up sheet. A standalone, pure
     * static dossier view for now (same convention as Lot/Batch profile
     * mockups) — not yet tied to a specific market/lot record.
     */
    public function pricingSheet(): Response
    {
        return Inertia::render('Market/PricingSheet', [
            'markets' => $this->market->marketPageListing(),
        ]);
    }

    /**
     * Display buyer coffee requests for the market to browse and respond to.
     */
    public function request(Request $request): Response
    {
        $userId = $request->user()->id;

        return Inertia::render('Market/MarketRequestPage', [
            'myRequests' => $this->buy->requestsForUser($userId),
            'orders' => OrderResource::collection(
                $this->orders->query()
                    ->with(['buyer', 'seller'])
                    ->where('type', 'request')
                    ->latest()
                    ->get(),
            )->resolve(),
        ]);
    }

    /**
     * Display seller coffee offers for the market to browse and respond to.
     */
    public function offers(): Response
    {
        return Inertia::render('Market/OfferPage', [
            'orders' => OrderResource::collection(
                $this->orders->query()
                    ->with(['buyer', 'seller'])
                    ->where('type', 'offer')
                    ->latest()
                    ->get(),
            )->resolve(),
        ]);
    }

    /**
     * Display the live auction board.
     */
    public function auction(): Response
    {
        return Inertia::render('Market/Auction');
    }

    /**
     * Display only the live listings matching the buyer's filter dialog
     * criteria — a dedicated results page reached from the market filter.
     */
    public function filter(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', 'string'],
            'origin' => ['nullable', 'string'],
            'process' => ['nullable', 'string'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_quality' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        return Inertia::render('Market/MarketFilterResults', [
            'markets' => MarketListingResource::collection($this->market->filteredListing($filters))->resolve(),
            'filters' => $filters,
        ]);
    }

    /**
     * The distinct coffee types, origins, and processes available for the
     * market filter dialog's dropdowns.
     */
    public function filterOptions(): JsonResponse
    {
        return response()->json($this->market->filterOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display a market listing's product profile.
     */
    public function show(Market $market): Response
    {
        $market = $this->market->inspectionListing($market->id);
        abort_unless($market, 404);

        return Inertia::render('Market/ProductProfile', [
            'item' => $this->market->show($market),
            'similar' => $market->type
                ? collect($this->market->listingsByType($market->type))
                    ->reject(fn (array $listing) => $listing['id'] === $market->id)
                    ->take(3)
                    ->values()
                    ->all()
                : [],
        ]);
    }

    /**
     * Confirm a Quick Buy order — adds the listing to the current user's
     * cart at the confirmed quantity (or increases it, if it's already
     * there). The actual checkout/payment step still happens from the
     * cart, same as adding any other listing.
     */
    public function buy(Request $request, Market $market): RedirectResponse
    {
        abort_unless(Market::query()->publiclyDiscoverable()->whereKey($market->id)->exists(), 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $this->cart->addItem($request->user()->id, 'market', $market->id, $validated['quantity']);

        return back()->with('success', "Added {$validated['quantity']} kg of \"{$market->title}\" to your cart.");
    }

    /**
     * Update the specified resource in storage. Owner only.
     */
    public function update(Request $request, Market $market): RedirectResponse
    {
        DB::transaction(function () use ($request, $market): void {
            $lockedMarket = Market::query()->lockForUpdate()->findOrFail($market->id);
            Gate::authorize('update', $lockedMarket);

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'origin' => ['nullable', 'string', 'max:255'],
                'type' => ['nullable', 'string', 'max:255'],
                'process' => ['nullable', 'string', 'max:255'],
                'price_per_kg' => ['required', 'numeric', 'min:0'],
                'quantity' => ['required', 'numeric', 'min:0', function (string $attribute, mixed $value, \Closure $fail) use ($lockedMarket): void {
                    $reservedUnits = WeightMath::toHundredths($lockedMarket->reserved_quantity);
                    $availableUnits = $lockedMarket->available_quantity !== null
                        ? WeightMath::toHundredths($lockedMarket->available_quantity)
                        : max(WeightMath::toHundredths($lockedMarket->quantity) - $reservedUnits, 0);
                    $adjustedAvailableUnits = $availableUnits + WeightMath::toHundredths($value) - WeightMath::toHundredths($lockedMarket->quantity);
                    if (WeightMath::toHundredths($value) < $reservedUnits || $adjustedAvailableUnits < 0) {
                        $fail('Listing quantity cannot be reduced below reserved stock or below stock already sold.');
                    }
                    $lotWeight = $lockedMarket->lot?->net_weight_kg;
                    if ($lotWeight !== null && WeightMath::toHundredths($value) > WeightMath::toHundredths($lotWeight)) {
                        $fail("Listing quantity cannot exceed the linked physical lot's recorded weight ({$lotWeight} kg).");
                    }
                }],
                'notes' => ['nullable', 'string', 'max:5000'],
            ]);

            $lot = $lockedMarket->lot_id !== null
                ? $lockedMarket->lot()->lockForUpdate()->first()
                : null;
            $coffeeType = strtolower(trim((string) ($validated['type'] ?? $lockedMarket->type)));
            if (($lockedMarket->lot_id !== null && (! $lot
                    || (int) $lot->user_id !== (int) $lockedMarket->user_id
                    || ! $lot->isMarketEligible()))
                || ($lockedMarket->lot_id === null && in_array($coffeeType, ['arabica', 'robusta'], true))) {
                throw ValidationException::withMessages([
                    'lot' => 'This listing does not have a valid physical lot owned by its seller and ready for market. Resolve the lot relationship before editing it.',
                ]);
            }

            // origin/type/process live in `metadata` now, not dedicated columns
            // — merge them in rather than overwrite, so other metadata keys
            // (demand, badges, target_market, image) survive this simple edit.
            $reservedUnits = WeightMath::toHundredths($lockedMarket->reserved_quantity);
            $availableUnits = $lockedMarket->available_quantity !== null
                ? WeightMath::toHundredths($lockedMarket->available_quantity)
                : max(WeightMath::toHundredths($lockedMarket->quantity) - $reservedUnits, 0);
            $adjustedAvailable = WeightMath::fromHundredths(
                $availableUnits + WeightMath::toHundredths($validated['quantity']) - WeightMath::toHundredths($lockedMarket->quantity),
            );
            $previousTerms = [
                'title' => $lockedMarket->title,
                'description' => $lockedMarket->description,
                'quantity' => (float) $lockedMarket->quantity,
                'available_quantity' => (float) $lockedMarket->available_quantity,
                'price_per_unit' => (float) $lockedMarket->price_per_unit,
                'currency' => $lockedMarket->currency,
                'unit' => $lockedMarket->unit,
                'pricing_type' => $lockedMarket->pricing_type,
                'minimum_order_quantity' => $lockedMarket->minimum_order_quantity,
                'delivery_location' => $lockedMarket->delivery_location,
                'incoterm' => $lockedMarket->incoterm,
                'payment_terms' => $lockedMarket->payment_terms,
                'origin' => $lockedMarket->origin,
                'type' => $lockedMarket->type,
                'process' => $lockedMarket->process,
            ];
            $nextTerms = [
                ...$previousTerms,
                'title' => $validated['name'],
                'description' => $validated['notes'] ?? null,
                'quantity' => (float) $validated['quantity'],
                'available_quantity' => $adjustedAvailable,
                'price_per_unit' => (float) $validated['price_per_kg'],
                'origin' => $validated['origin'] ?? null,
                'type' => $validated['type'] ?? null,
                'process' => $validated['process'] ?? null,
            ];
            $metadata = [
                ...($lockedMarket->metadata ?? []),
                'origin' => $validated['origin'] ?? null,
                'type' => $validated['type'] ?? null,
                'process' => $validated['process'] ?? null,
            ];
            if ($previousTerms !== $nextTerms) {
                $metadata['commercial_terms_history'] = [
                    ...($metadata['commercial_terms_history'] ?? []),
                    [
                        'changed_at' => now()->toIso8601String(),
                        'changed_by_user_id' => (int) $request->user()->id,
                        'terms' => $previousTerms,
                    ],
                ];
            }
            $lockedMarket->update([
                'title' => $validated['name'],
                'price_per_unit' => $validated['price_per_kg'],
                'quantity' => $validated['quantity'],
                'available_quantity' => $adjustedAvailable,
                'description' => $validated['notes'] ?? null,
                'metadata' => array_filter($metadata, fn ($value) => $value !== null),
            ]);
        });

        return back();
    }

    /** Withdraw a listing while retaining its linked trade history. */
    public function destroy(Market $market): RedirectResponse
    {
        DB::transaction(function () use ($market): void {
            $lockedMarket = Market::query()->lockForUpdate()->findOrFail($market->id);
            Gate::authorize('delete', $lockedMarket);
            $lockedMarket->update(['status' => 'withdrawn']);
        });

        return redirect()->route('market.index');
    }

    /**
     * Add up to MarketImageService::MAX_IMAGES gallery photos to a
     * listing — owner only. Extra files beyond the remaining slots are
     * silently dropped rather than erroring, so a seller can always just
     * select their whole folder without doing the math themselves.
     */
    public function storeImages(Request $request, Market $market): RedirectResponse
    {
        Gate::authorize('update', $market);

        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ImageUploadHelper::itemRules(),
        ]);

        $this->marketImages->store($market, $validated['images']);

        return back();
    }

    /**
     * Remove one gallery photo from a listing — owner only.
     */
    public function destroyImage(Market $market, MarketImage $image): RedirectResponse
    {
        Gate::authorize('update', $market);
        abort_unless($image->market_id === $market->id, 404);

        $this->marketImages->delete($image);

        return back();
    }

    /**
     * Display the full market analysis briefing for stakeholders — plain
     * -language stats plus a wider intelligence bundle (opportunities,
     * risks, competitors, trade flows, forecasts, currency, and top
     * trading parties) assembled from the platform's real data.
     */
    public function analyseMarket(): Response
    {
        $signals = $this->forecasts->signals();

        return Inertia::render('Market/MarketAnalysisPage', [
            'analysis' => $this->market->marketAnalysis(),
            'intel' => [
                'opportunities' => $this->market->marketOpportunities(),
                'competitors' => $this->market->competitorLandscape(),
                'tradeFlows' => $this->market->tradeFlows(),
                'forecast' => [
                    'price' => ForecastResource::collection($this->forecasts->horizons())->resolve(),
                    'demand' => ForecastResource::collection($signals->where('category', 'Demand')->values())->resolve(),
                    'weather' => ForecastResource::collection($signals->whereIn('category', ['Weather', 'Harvest'])->values())->resolve(),
                    'export' => ForecastResource::collection($signals->where('category', 'Export')->values())->resolve(),
                    'risk' => ForecastResource::collection($signals->where('direction', 'down')->values())->resolve(),
                ],
                'exchangeRates' => ExchangeRateResource::collection($this->exchangeRates->all())->resolve(),
                'topBuyers' => $this->orders->topBuyers(),
                'topSellers' => $this->orders->topSellers(),
            ],
        ]);
    }

    /**
     * Display the coffee production comparison tool for coffee-growing
     * countries, inside the market container so it sits alongside the
     * rest of the market's intelligence pages.
     */
    public function compareCountries(): Response
    {
        return Inertia::render('Market/ComparePage', [
            'producers' => CountryResource::collection($this->countries->coffeeProducers())->resolve(),
        ]);
    }
}
