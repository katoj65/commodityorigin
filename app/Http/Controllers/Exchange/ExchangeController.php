<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Models\CropVarietyMetadata;
use App\Models\FobMetadata;
use App\Models\Offer;
use App\Models\Order;
use App\Services\CommodityOriginMetadataService;
use App\Services\OfferService;
use App\Services\MarketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExchangeController extends Controller
{
    public function __construct(
        private readonly MarketService $market,
        private readonly CommodityOriginMetadataService $origins,
        private readonly OfferService $offers,
    ) {
    }

    /** Display available public coffee listings on the Coffee Exchange. */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'origin' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:100'],
            'process' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('Exchange/Index', [
            'lots' => $this->market->exchangeListing(12, $filters),
            'listingStats' => $this->market->exchangeListingStats(),
            'physicalBenchmarks' => $this->market->exchangePhysicalBenchmarks(),
            'exchangeActivities' => $this->market->exchangeActivityFeed(),
            'filterOptions' => $this->market->filterOptions(),
            'filters' => $filters,
            'openOffersCount' => $this->offers->countOpen(),
        ]);
    }

    public function trades(Request $request): Response
    {
        $trades = Order::query()
            ->with('market.lot')
            ->where('type', 'coffee_exchange_trade')
            ->where(fn ($query) => $query->where('buyer_id', $request->user()->id)->orWhere('seller_id', $request->user()->id))
            ->latest()
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'listing' => $order->market?->title,
                'lot_code' => $order->market?->lot?->lot_number,
                'quantity' => (float) $order->quantity,
                'unit' => $order->unit,
                'total_amount' => (float) $order->total_amount,
                'currency' => $order->currency,
                'created_at' => $order->created_at?->toIso8601String(),
            ])->values();

        return Inertia::render('Exchange/TradesPage', ['trades' => $trades]);
    }

    /**
     * Display the Offers hub — pre-trade negotiation of price, Incoterms,
     * and escrow terms prior to binding order execution. Also handles the
     * Offers page's filter bar: the Filter button sends the current
     * search/origin/coffee type/status values back to this same route as
     * query params, and the page re-renders with the filtered offers.
     */
    public function offers(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'coffee_type' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
        ]);

        $userId = $request->user()->id;

        $rows = $this->offers->allOrderedByStatus()
            ->map(fn (Offer $offer) => $this->offers->shapeForUser($offer, $userId))
            ->all();

        return Inertia::render('Exchange/OffersPage', [
            'originOptions' => $this->origins->activeNames(),
            'coffeeTypeOptions' => CropVarietyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'fobOptions' => FobMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->pluck('name'),
            'offers' => $this->filterOffers($filters, $rows),
            'filters' => $filters,
            'offerStats' => $this->offers->pipelineStats(),
        ]);
    }

    /**
     * Display a single offer's negotiation profile — the full commercial
     * terms, round-by-round history, and counterparty detail for one
     * offer, reached from the Offers hub table.
     */
    public function offerProfile(Request $request, Offer $offer): Response
    {
        $offer->load(['user', 'market.user']);

        return Inertia::render('Exchange/OfferProfile', [
            'offerId' => $offer->offer_number,
            'offer' => $this->offers->shapeProfile($offer, $request->user()->id),
        ]);
    }

    /**
     * Handle the Offers hub's "Make an Offer" modal: validate the buyer's
     * proposed price, quantity, and Incoterms port against an open offer
     * listing, then hand off to the service to apply and move it into
     * pending review.
     */
    public function submitOffer(Request $request, Offer $offer): RedirectResponse
    {
        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0.01'],
            'quantity' => ['required', 'numeric', 'min:1'],
            'incoterm' => ['required', 'string', Rule::in(FobMetadata::query()->where('is_active', true)->pluck('name'))],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->offers->submitOffer($offer, $request->user()->id, $validated);

        return redirect()->route('exchange.offers')->with('success', 'Offer submitted for review.');
    }

    /**
     * Apply the Offers page's filter bar to a set of offer rows: a
     * case-insensitive search across the offer id/name/counterparty, plus
     * exact-ish matches on origin, coffee type, and status.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function filterOffers(array $filters, array $rows): array
    {
        $search = isset($filters['search']) && $filters['search'] !== ''
            ? strtolower($filters['search'])
            : null;
        $origin = $filters['origin'] ?? null;
        $coffeeType = $filters['coffee_type'] ?? null;
        $status = $filters['status'] ?? null;

        return array_values(array_filter(
            $rows,
            function (array $offer) use ($search, $origin, $coffeeType, $status): bool {
                if ($search !== null) {
                    $haystack = strtolower($offer['id'].' '.$offer['name'].' '.$offer['counterparty']);
                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                if ($origin && $origin !== 'all' && ! str_contains(strtolower($offer['origin']), strtolower($origin))) {
                    return false;
                }

                if ($coffeeType && $coffeeType !== 'all' && ! str_contains(strtolower($offer['name']), strtolower($coffeeType))) {
                    return false;
                }

                if ($status && ! in_array($status, ['all', 'active-first'], true) && ! str_contains(strtolower($offer['status']), strtolower($status))) {
                    return false;
                }

                return true;
            },
        ));
    }

    }
