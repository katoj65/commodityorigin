<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Models\FobMetadata;
use App\Models\NegotiationConversation;
use App\Models\Offer;
use App\Models\Order;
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
     * Display a single offer's negotiation profile — the full commercial
     * terms, round-by-round history, and counterparty detail for one
     * offer, reached from the Offers hub table.
     */
    public function offerProfile(Request $request, Offer $offer): Response
    {
        $offer->load([
            'user',
            'market.user',
            'market.lot.sensoryProfile',
            'proposals' => fn ($query) => $query
                ->with('buyer:id,first_name,last_name')
                ->orderBy('submitted_at')
                ->orderBy('id'),
        ]);
        $conversationId = null;
        if ($request->integer('conversation') > 0) {
            $conversation = NegotiationConversation::query()
                ->whereKey($request->integer('conversation'))
                ->where('context_type', $offer->getMorphClass())
                ->where('context_id', $offer->id)
                ->first();
            if ($conversation?->includesParticipant($request->user())) {
                $conversationId = $conversation->id;
            }
        }
        if ($conversationId === null && $request->user()->canBuyCoffee()) {
            $conversationId = NegotiationConversation::query()
                ->where('context_type', $offer->getMorphClass())
                ->where('context_id', $offer->id)
                ->where('buyer_user_id', $request->user()->id)
                ->latest('last_message_at')
                ->latest('id')
                ->value('id');
        }

        return Inertia::render('Exchange/OfferProfile', [
            'offerId' => $offer->offer_number,
            'offer' => $this->offers->shapeProfile($offer, $request->user()->id),
            'incoterms' => FobMetadata::active()->pluck('name')->values(),
            'conversationId' => $conversationId,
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

        return redirect()->route('offers.show', $offer)->with('success', 'Your offer has been submitted for review.');
    }

    }
