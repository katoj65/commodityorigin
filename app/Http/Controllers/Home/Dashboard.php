<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceIndexResource;
use App\Models\Market;
use App\Models\Lot;
use App\Models\Order;
use App\Models\Offer;
use App\Models\Batch;
use App\Models\FarmCollection;
use App\Models\RoleMetadata;
use App\Models\SampleRequest;
use App\Services\AuctionService;
use App\Services\BusinessProfileService;
use App\Services\MarketService;
use App\Services\PriceIndexService;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Dashboard extends Controller
{
    public function __construct(
        private readonly ProfileService $profiles,
        private readonly BusinessProfileService $businessProfiles,
        private readonly MarketService $market,
        private readonly PriceIndexService $priceIndexes,
        private readonly AuctionService $auctions,
    ) {
    }

    /**
     * Legacy entry point — role-based routing was moved to dashboard().
     * Kept to avoid breaking any existing route references.
     */
    public function userDashboard()
    {
        // Role-specific routing is commented out; all roles now route through dashboard()
        // if ($role === 'buyer') {
        //     return self::buyerDashboard($request);
        // } elseif ($role === 'seller') {
        //     return self::sellerDashboard($request);
        // } elseif ($role === 'admin') {
        //     return self::adminDashboard($request);
        // } elseif ($role === 'investor') {
        //     return self::investorDashboard($request);
        // } elseif ($role === 'farmer') {
        //     return self::farmerDashboard($request);
        // } elseif ($role === 'exporter') {
        //     return self::exporterDashboard($request);
        // }

        return Inertia::render('Dashboard');
    }


    // ── Role-specific dashboards ─────────────────────────────────────────────
    // Each method loads the user profile, active roles, and determines whether
    // the role-selection modal should be shown on first load.

    /** Buyer-facing dashboard */
    static function buyerDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile          = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        return Inertia::render('Dashboards/BuyerDashboard', [
            'title'               => 'Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }

    /** Seller-facing dashboard */
    static function sellerDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile          = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        return Inertia::render('Dashboard', [
            'title'               => 'Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }

    /** Admin-facing dashboard */
    static function adminDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile          = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        return Inertia::render('Dashboards/AdminDashboard', [
            'title'               => 'Admin Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }

    /** Investor-facing dashboard */
    static function investorDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile          = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        return Inertia::render('Dashboards/DashboardInvestor', [
            'title'               => 'Investor Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }

    /** Farmer-facing dashboard */
    static function farmerDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile          = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';

        return Inertia::render('Dashboards/DashboardFarmer', [
            'title'               => 'Farmer Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }

    /** Exporter-facing dashboard */
    static function exporterDashboard(Request $request)
    {
        $user  = $request->user()->loadMissing('profile');
        $roles = RoleMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $hasProfile = ! is_null($user->profile);
        $showSelectRoleModal = $hasProfile && $user->role === 'user';


        return Inertia::render('Dashboards/DashboardExporter', [
            'title'               => 'Exporter Dashboard',
            'hasProfile'          => $hasProfile,
            'currentRole'         => $user->role,
            'roles'               => $roles,
            'showSelectRoleModal' => $showSelectRoleModal,
        ]);
    }


    // ── Primary authenticated dashboard ─────────────────────────────────────

    /**
     * Default dashboard for all authenticated users.
     * Passes crop grades (for the Quick Buy modal grade dropdown).
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        // System administrators use the admin workspace. Buyer and seller
        // dashboards are selected from the user's transaction-specific role.
        if ($user->isAdmin()) {
            return Inertia::render('Dashboards/Admin');
        }

        return match ($user->tradingRole()) {
            'buyer' => $this->buyerWorkspaceSummary($request),
            'seller' => Inertia::render('Dashboards/Seller', [
                'workspaceStats' => [
                    'farm_collections' => FarmCollection::query()->where('user_id', $user->id)->count(),
                    'batches' => Batch::query()->where('user_id', $user->id)->count(),
                    'lots' => Lot::query()->where('user_id', $user->id)->count(),
                    'offers' => Offer::query()->where('user_id', $user->id)->count(),
                    'inventory_kg' => (float) Lot::query()->where('user_id', $user->id)->sum('net_weight_kg'),
                    'active_offers' => Market::query()
                        ->where('user_id', $user->id)
                        ->where('status', 'live')
                        ->where('is_public', true)
                        ->whereNotNull('lot_id')
                        ->where('available_quantity', '>', 0)
                        ->whereHas('lot', fn ($query) => $query->whereColumn('lots.user_id', 'markets.user_id'))
                        ->where(fn ($query) => $query
                            ->whereNull('markets.metadata->offer_expires_at')
                            ->orWhereDate('markets.metadata->offer_expires_at', '>=', now()->toDateString()))
                        ->distinct('lot_id')
                        ->count('lot_id'),
                    'pending_sales' => Order::query()->where('seller_id', $user->id)->where('status', 'pending')->count(),
                    'completed_sales' => Order::query()->where('seller_id', $user->id)->where('status', 'completed')->count(),
                ],
            ]),
            // Combined and non-trading accounts retain the general dashboard.
            default => $this->generalDashboard($request),
        };
    }

    private function buyerWorkspaceSummary(Request $request): Response
    {
        $user = $request->user();
        $userId = $user->id;
        $ownedRequests = fn ($query) => $query->where(function ($ownership) use ($userId): void {
            $ownership->where('user_id', $userId)
                ->orWhere('created_by_user_id', $userId);
        });
        $coffeeDiscovery = $this->market->buyerDiscoveryListings($userId, 10);
        $myLots = Lot::query()
            ->where('user_id', $userId)
            ->latest('created_at')
            ->latest('id')
            ->get([
                'id', 'lot_number', 'lot_name', 'grade', 'process', 'origin', 'region',
                'net_weight_kg', 'quantity_bags', 'status', 'created_at',
            ]);
        $recommendedOffers = Offer::query()
            ->where('status', 'pending')
            ->with([
                'user:id,first_name,last_name,email',
                'market:id,title,metadata',
            ])
            ->latest('created_at')
            ->latest('id')
            ->get()
            ->map(fn (Offer $offer): array => [
                'id' => $offer->id,
                'reference' => $offer->offer_number,
                'grade' => trim(implode(' ', array_filter([
                    $offer->crop_type,
                    $offer->variety,
                    $offer->grade,
                ]))) ?: 'Coffee offer',
                'submitted_by' => (int) $offer->user_id === (int) $userId
                    ? 'You'
                    : ($offer->user?->name ?? 'Offer participant'),
                'origin' => $offer->market?->origin ?: 'Origin not recorded',
                'quantity' => number_format((float) $offer->quantity, 2).' kg',
                'price' => $offer->currency.' '.number_format((float) $offer->unit_price, 2).'/kg',
                'delivery' => $offer->incoterm ?: 'Terms not recorded',
                'status' => 'Pending',
                'created_at' => $offer->created_at?->toIso8601String(),
            ])
            ->values();
        $dataRefreshedAt = now()->toIso8601String();

        return Inertia::render('Dashboards/Buyer', [
            // Show public live market records newest first. The dashboard marks
            // rows that cannot proceed through the existing physical-lot buy flow.
            'coffeeDiscovery' => $coffeeDiscovery,
            'myLots' => $myLots,
            'recommendedOffers' => $recommendedOffers,
            'inventoryActive' => $user->hasActiveInventory(),
            'dataRefreshedAt' => $dataRefreshedAt,
            'summaryStats' => [
                'sourcingRequests' => LotRequest::query()->where($ownedRequests)->count(),
                'quotationsReceived' => LotRequestQuote::query()
                    ->whereHas('lotRequest', $ownedRequests)
                    ->where('status', '!=', 'withdrawn')
                    ->count(),
                'activePurchases' => Order::query()
                    ->whereHas('items')
                    ->where('buyer_id', $userId)
                    ->whereNotIn('status', ['cancelled', 'delivered', 'completed'])
                    ->count(),
                'marketCoffeeLots' => $coffeeDiscovery->total(),
            ],
        ]);
    }

    /** Dashboard for combined or non-trading accounts. */
    private function generalDashboard(Request $request): Response
    {
        $user = $request->user();
        $hasProfile = ! is_null($this->profiles->forUser($user->id));

        $tradingRole = $user->tradingRole();
        $needsTradingRole = ! $tradingRole && (
            $user->role === 'user'
            || (! $hasProfile && in_array($user->role, ['personal', 'business'], true))
        );
        $tradingRoles = RoleMetadata::query()
            ->whereIn('slug', ['buyer', 'seller', 'buyer_seller'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        $dashboardStats = [
            'liveOffers' => Market::query()
                ->where('status', 'live')
                ->where('is_public', true)
                ->whereNotNull('lot_id')
                ->where('available_quantity', '>', 0)
                ->count(),
            'myLiveOffers' => Market::query()
                ->where('user_id', $user->id)
                ->where('status', 'live')
                ->where('is_public', true)
                ->whereNotNull('lot_id')
                ->where('available_quantity', '>', 0)
                ->count(),
            'myBuyerRequests' => LotRequest::query()
                ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('created_by_user_id', $user->id))
                ->count(),
            'incomingBuyerRequests' => LotRequest::query()
                ->whereHas('market', fn ($query) => $query->where('user_id', $user->id))
                ->count(),
            'mySampleRequests' => SampleRequest::query()->where('requester_user_id', $user->id)->count(),
            'incomingSampleRequests' => SampleRequest::query()->where('seller_user_id', $user->id)->count(),
            'myTrades' => Order::query()
                ->whereHas('items')
                ->where(fn ($query) => $query->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
                ->count(),
            'allBuyerRequests' => LotRequest::query()->count(),
            'allSampleRequests' => SampleRequest::query()->count(),
            'allCoffeeTrades' => Order::query()->whereHas('items')->count(),
        ];

        return Inertia::render('GeneralDashboard', [
            'hasProfile' => $hasProfile,
            'tradingRole' => $tradingRole,
            'systemRole' => $user->role,
            'needsTradingRole' => $needsTradingRole,
            'tradingRoles' => $tradingRoles,
            'businessTypeOptions' => $this->businessProfiles->businessTypeOptions(),
            'dashboardStats' => $dashboardStats,
        ]);
    }

    // ── KPI drill-down pages ─────────────────────────────────────────────────
    // Each headline KPI on the general dashboard (Arabica, Robusta, Coffee C
    // Price, Market Sentiment) links here to let a user dig deeper into the
    // real listings and reference prices behind that number, at
    // /dashboard/{kpi}. Unknown slugs 404 rather than silently rendering
    // an empty page.

    /**
     * Render a KPI's drill-down page.
     */
    public function kpi(Request $request, string $kpi): Response
    {
        return match ($kpi) {
            'arabica' => $this->arabicaKpi(),
            'robusta' => $this->robustaKpi(),
            'coffee-c-price' => $this->coffeeCPriceKpi(),
            'market-sentiment' => $this->marketSentimentKpi(),
            default => throw new NotFoundHttpException(),
        };
    }

    /**
     * Every live Arabica listing, plus the admin-curated Uganda Arabica
     * reference price, if one exists.
     */
    private function arabicaKpi(): Response
    {
        $listings = $this->market->listingsByType('arabica');

        return Inertia::render('Dashboards/KpiArabica', [
            'listings' => $listings,
            'referencePrice' => $this->referencePriceFor('Arabica'),
            'stats' => $this->listingStats($listings),
        ]);
    }

    /**
     * Every live Robusta listing, plus the admin-curated Robusta
     * reference price, if one exists.
     */
    private function robustaKpi(): Response
    {
        $listings = $this->market->listingsByType('robusta');

        return Inertia::render('Dashboards/KpiRobusta', [
            'listings' => $listings,
            'referencePrice' => $this->referencePriceFor('Robusta'),
            'stats' => $this->listingStats($listings),
        ]);
    }

    /**
     * The full admin-curated price index — the closest real equivalent
     * this app has to a "Coffee C" benchmark price feed.
     */
    private function coffeeCPriceKpi(): Response
    {
        $indexes = $this->priceIndexes->all();

        return Inertia::render('Dashboards/KpiCoffeeCPrice', [
            'indexes' => PriceIndexResource::collection($indexes)->resolve(),
            'averagePrice' => $indexes->isNotEmpty() ? round((float) $indexes->avg('current_price'), 2) : null,
            'activeCount' => $indexes->where('status', 'active')->count(),
        ]);
    }

    /**
     * How live listings split across demand tiers, and the auction
     * exchange's own live bidding activity — real signals rolled into a
     * single "market sentiment" view.
     */
    private function marketSentimentKpi(): Response
    {
        return Inertia::render('Dashboards/KpiMarketSentiment', [
            'demand' => $this->market->demandBreakdown(),
            'auctionOverview' => $this->auctions->overview(request()->user()->id),
        ]);
    }

    /**
     * Look up a price index entry by its item name, shaped for display.
     */
    private function referencePriceFor(string $item): ?array
    {
        $index = $this->priceIndexes->forItem($item) ?? $this->priceIndexes->forItemLike($item);

        return $index ? PriceIndexResource::make($index)->resolve() : null;
    }

    /**
     * Real aggregate stats over a shaped listing array — count, average
     * price, and total volume.
     *
     * @param  array<int, array<string, mixed>>  $listings
     * @return array<string, mixed>
     */
    private function listingStats(array $listings): array
    {
        $count = count($listings);
        $prices = array_column($listings, 'price_per_kg');
        $quantities = array_column($listings, 'quantity');

        return [
            'count' => $count,
            'average_price_per_kg' => $count > 0 ? round(array_sum($prices) / $count, 2) : null,
            'total_quantity_kg' => round(array_sum($quantities), 2),
        ];
    }
}
