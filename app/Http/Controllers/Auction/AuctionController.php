<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Services\AuctionService;
use App\Services\AuctionManagementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuctionController extends Controller
{
    public function __construct(
        private readonly AuctionService $auctions,
        private readonly AuctionManagementService $management,
        private readonly AuctionManagementController $adminWorkspace,
    ) {
    }

    /**
     * Display the auction workspace. Administrators manage auctions here;
     * other authenticated users see the buyer-facing auction exchange.
     */
    public function index(Request $request): Response
    {
        if ($request->user()->role === 'admin') {
            return $this->adminWorkspace->index($request);
        }

        return Inertia::render('Auction/Index', [
            'auctions' => $this->management->publicListings($request->user()),
            'pagination' => ['query' => $request->query()],
        ]);
    }

    /**
     * Live auctions — lots open for bidding right now, plus the ones
     * ending soonest.
     */
    public function live(Request $request): Response
    {
        if ($request->user()->role === 'admin') {
            return $this->adminWorkspace->index($request->merge(['status' => 'live']));
        }

        return Inertia::render('Auction/Index', ['auctions' => $this->management->publicListings($request->user()), 'pagination' => ['query' => $request->query()]]);
    }

    /** Display a status-filtered view of the administrator auction workspace. */
    public function statusView(Request $request, string $view): Response
    {
        return $this->adminWorkspace->index($request->merge(['status' => str_replace('-', '_', $view)]));
    }

    /**
     * Every bid the acting user has placed.
     */
    public function myBids(Request $request): Response
    {
        return Inertia::render('Auction/MyBids', ['myBids' => $this->management->buyerBids($request->user())]);
    }

    /**
     * Every buyer who has placed at least one bid, ranked by total bid
     * value — the roster behind the "Active Buyers" KPI.
     */
    public function activeBuyers(Request $request): Response
    {
        return $this->renderPage($request, 'Auction/ActiveBuyers', [
            'buyers' => $this->auctions->activeBuyers(),
        ]);
    }

    /**
     * Display a single auction as the bidding workspace.
     */
    public function show(Request $request, Auction $auction): Response
    {
        abort_unless($auction->auction_reference && in_array($auction->status, ['scheduled', 'live', 'closing', 'closed', 'pending_award', 'awarded', 'unsuccessful', 'cancelled', 'completed'], true), 404);
        $auction->load(['lot', 'seller', 'bids' => fn ($query) => $query->where('status', 'valid')->with('user')->orderByDesc('bid_amount')->orderBy('created_at')]);
        $highest = $auction->bids->first();
        $user = $request->user();
        $visible = $auction->eligibility_type === 'verified_buyers'
            || (int) $auction->owner_user_id === (int) $user->id
            || (int) $auction->seller_user_id === (int) $user->id
            || $auction->participants()->where('user_id', $user->id)->exists();
        $eligible = $user->role === 'buyer' && $user->email_verified_at && $visible;
        abort_unless($user->role === 'admin' || $visible, 404);

        return Inertia::render('Auction/Show', [
            'auction' => [
                'id' => $auction->id, 'reference' => $auction->auction_reference, 'status' => $auction->status,
                'lot' => ['id' => $auction->lot_id, 'reference' => $auction->lot?->lot_number, 'name' => $auction->lot?->lot_name,
                    'coffee' => $auction->lot?->variety, 'grade' => $auction->lot?->grade, 'origin' => $auction->lot?->origin,
                    'region' => $auction->lot?->region, 'process' => $auction->lot?->process,
                    'quality_score' => $auction->lot?->quality_score, 'screen' => $auction->lot?->screen,
                    'moisture' => $auction->lot?->moisture, 'weight' => $auction->lot?->net_weight_kg],
                'seller' => $auction->seller?->name, 'quantity' => (float) $auction->quantity,
                'unit' => $auction->unit, 'starting_price' => (float) $auction->price_per_kg,
                'highest_bid' => $highest ? (float) $highest->bid_amount : null,
                'bid_increment' => (float) $auction->bid_increment, 'currency' => $auction->currency,
                'bid_count' => $auction->bids->count(), 'opens_at' => $auction->opens_at?->toIso8601String(),
                'closes_at' => $auction->closes_at?->toIso8601String(), 'timezone' => $auction->timezone,
                'selling_basis' => $auction->selling_basis, 'delivery_location' => $auction->delivery_location,
                'delivery_timeframe' => $auction->delivery_timeframe, 'payment_terms' => $auction->payment_terms,
                'logistics_conditions' => $auction->logistics_conditions, 'inspection_requirements' => $auction->inspection_requirements,
                'bids' => $auction->bids->map(fn ($bid): array => [
                    'reference' => $bid->bid_reference, 'amount' => (float) $bid->bid_amount,
                    'placed_at' => $bid->created_at?->toIso8601String(),
                    'bidder' => $user->role === 'admin' ? $bid->user?->name : 'Eligible buyer',
                ])->values(),
            ],
            'canBid' => $eligible && ! in_array((int) $user->id, [(int) $auction->owner_user_id, (int) $auction->seller_user_id], true)
                && in_array($auction->status, ['live', 'closing'], true)
                && $auction->opens_at?->isPast() && $auction->closes_at?->isFuture(),
            'isAdmin' => $user->role === 'admin',
        ]);
    }

    /**
     * Render an auction-section page with the KPI overview every page
     * under the auction layout shares, merged with that page's own data.
     *
     * @param  array<string, mixed>  $data
     */
    private function renderPage(Request $request, string $component, array $data = []): Response
    {
        return Inertia::render($component, [
            'overview' => $this->auctions->overview($request->user()->id),
            ...$data,
        ]);
    }
}
