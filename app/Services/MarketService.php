<?php

namespace App\Services;

use App\Http\Resources\LotImageResource;
use App\Http\Resources\MarketImageResource;
use App\Models\Bid;
use App\Models\CoffeeGrowingRegion;
use App\Models\FarmSustainabilityPractice;
use App\Models\LotRequest;
use App\Models\Market;
use App\Models\Order;
use App\Models\SustainabilityPracticesMetadata;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class MarketService
{
    public function __construct(private readonly LotService $lots)
    {
    }

    /**
     * Get a base query builder for markets.
     */
    public function query(): Builder
    {
        return Market::query();
    }

    /**
     * Get every live market listing, newest first.
     *
     * @return Collection<int, Market>
     */
    public function liveMarkets(): Collection
    {
        return Market::query()
            ->where('status', 'live')
            // Market::getImageAttribute() reads through to the lot's own
            // cover/gallery photo — eager-load both so that doesn't N+1.
            ->with('lot.images')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Shape live markets for the main market directory page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function marketPageListing(): array
    {
        return $this->liveMarkets()
            ->map(fn (Market $market): array => $this->shapeListing($market))
            ->all();
    }

    /**
     * The most recently created featured live listings, for the market
     * page's spotlight grid.
     *
     * @return array<int, array<string, mixed>>
     */
    public function featuredListing(int $limit = 3): array
    {
        return Market::query()
            ->where('status', 'live')
            ->where('is_featured', true)
            ->with('lot.images')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (Market $market): array => $this->shapeListing($market))
            ->all();
    }

    /**
     * Live listings of a given coffee type (e.g. "arabica", "robusta"),
     * matched case-insensitively since the metadata-backed type column
     * has inconsistent casing across older listings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listingsByType(string $type): array
    {
        return $this->liveMarkets()
            ->filter(fn (Market $market) => strtolower((string) $market->type) === strtolower($type))
            ->map(fn (Market $market): array => $this->shapeListing($market))
            ->values()
            ->all();
    }

    /**
     * How live listings split across demand tiers (high/medium/low), plus
     * a simple weighted sentiment score — real math over real listings,
     * not a fabricated figure.
     *
     * @return array<string, mixed>
     */
    public function demandBreakdown(): array
    {
        $weights = ['high' => 100, 'medium' => 60, 'low' => 20];

        $live = $this->liveMarkets();
        $total = $live->count();

        $tiers = collect(['high', 'medium', 'low'])
            ->map(function (string $tier) use ($live, $total) {
                $listings = $live->filter(fn (Market $market) => strtolower((string) $market->demand) === $tier)->values();

                return [
                    'tier' => $tier,
                    'count' => $listings->count(),
                    'percentage' => $total > 0 ? round(($listings->count() / $total) * 100, 1) : 0.0,
                    'listings' => $listings->map(fn (Market $market) => $this->shapeListing($market))->values()->all(),
                ];
            });

        $scored = $tiers->sum(fn (array $tier) => $tier['count'] * $weights[$tier['tier']]);
        $unspecified = $total - $tiers->sum('count');

        return [
            'total_listings' => $total,
            'unspecified' => $unspecified,
            'sentiment_score' => $total > 0 ? (int) round($scored / $total) : null,
            'tiers' => $tiers->values()->all(),
        ];
    }

    /**
     * Shape a single market listing the same way everywhere it's listed.
     *
     * @return array<string, mixed>
     */
    private function shapeListing(Market $market): array
    {
        return [
            'id' => $market->id,
            'lot_code' => $market->lot_code,
            'name' => $market->title,
            'origin' => $market->origin,
            'type' => $market->type,
            'process' => $market->process,
            'quality_score' => (float) ($market->quality_score ?? 0),
            'quantity' => (float) ($market->quantity ?? 0),
            'available_quantity' => (float) ($market->available_quantity ?? 0),
            'unit' => $market->unit,
            'currency' => $market->currency,
            'price_per_kg' => (float) ($market->price_per_unit ?? 0),
            'pricing_type' => $market->pricing_type,
            'demand' => $market->demand,
            'badges' => $market->badges ?? [],
            'target_market' => $market->target_market,
            'status' => $market->status,
            'is_featured' => (bool) $market->is_featured,
            'image' => $market->image,
        ];
    }

    /**
     * Query live markets narrowed down by the buyer's filter criteria —
     * coffee type, origin, process, price range, and minimum quality.
     * Type/origin/process/quality_score live in `metadata` now, not
     * dedicated columns, so they're filtered via JSON path queries.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Market>
     */
    public function filteredListing(array $filters): Collection
    {
        return $this->query()
            ->where('status', 'live')
            ->with('lot.images')
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('metadata->type', $type))
            ->when($filters['origin'] ?? null, fn (Builder $q, string $origin) => $q->where('metadata->origin', $origin))
            ->when($filters['process'] ?? null, fn (Builder $q, string $process) => $q->where('metadata->process', $process))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $min) => $q->where('price_per_unit', '>=', $min))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $max) => $q->where('price_per_unit', '<=', $max))
            ->when($filters['min_quality'] ?? null, fn (Builder $q, $min) => $q->where('metadata->quality_score', '>=', $min))
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * The distinct coffee types, origins, and processes available across
     * live listings — populates the market filter dialog's dropdowns.
     *
     * @return array<string, array<int, string>>
     */
    public function filterOptions(): array
    {
        $listings = $this->liveMarkets();

        return [
            'types' => $listings->pluck('type')->filter()->unique()->sort()->values()->all(),
            'origins' => $listings->pluck('origin')->filter()->unique()->sort()->values()->all(),
            'processes' => $listings->pluck('process')->filter()->unique()->sort()->values()->all(),
        ];
    }

    /**
     * How many listings are currently live — used for market-count badges
     * across pages, without paying for exchangeListing()'s full shape/bid
     * lookup.
     */
    public function liveCount(): int
    {
        return Market::where('status', 'live')->count();
    }

    /**
     * Live listings shaped for the Exchange trading floor's coffee listings
     * table, paginated newest first — richer than marketPageListing() (pulls
     * in the underlying lot's grade and screen, the seller name, and the
     * highest real bid per lot so auction rows don't need a fabricated
     * suggested amount).
     */
    public function exchangeListing(int $perPage = 10): LengthAwarePaginator
    {
        $availableQuantitySql = '(CASE
            WHEN markets.available_quantity IS NOT NULL THEN markets.available_quantity
            WHEN markets.quantity > COALESCE(markets.reserved_quantity, 0) THEN markets.quantity - COALESCE(markets.reserved_quantity, 0)
            ELSE 0
        END)';

        $paginator = Market::query()
            ->where('status', 'live')
            ->where('is_public', true)
            ->whereNotNull('lot_id')
            ->whereRaw($availableQuantitySql.' > 0')
            // The normal lot publication flow permits one market listing per
            // lot. If legacy data contains duplicates, show only the newest
            // eligible listing for that physical lot.
            ->whereNotExists(function ($query) use ($availableQuantitySql): void {
                $query->selectRaw('1')
                    ->from('markets as newer_market')
                    ->whereColumn('newer_market.lot_id', 'markets.lot_id')
                    ->where('newer_market.status', 'live')
                    ->where('newer_market.is_public', true)
                    ->whereNotNull('newer_market.lot_id')
                    ->whereRaw(str_replace('markets.', 'newer_market.', $availableQuantitySql).' > 0')
                    ->where(function ($newer): void {
                        $newer->whereColumn('newer_market.created_at', '>', 'markets.created_at')
                            ->orWhere(function ($sameTime): void {
                                $sameTime->whereColumn('newer_market.created_at', 'markets.created_at')
                                    ->whereColumn('newer_market.id', '>', 'markets.id');
                            });
                    });
            })
            ->with(['lot', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $lotIds = collect($paginator->items())->pluck('lot_id')->filter()->unique();

        $highestBids = Bid::query()
            ->whereIn('lot_id', $lotIds)
            ->selectRaw('lot_id, MAX(bid_amount) as highest')
            ->groupBy('lot_id')
            ->pluck('highest', 'lot_id');

        return $paginator->through(
            fn (Market $market): array => $this->shapeExchangeListing($market, $highestBids->get($market->lot_id)),
        );
    }

    /**
     * Shape a single market listing for the Exchange table row.
     *
     * @return array<string, mixed>
     */
    private function shapeExchangeListing(Market $market, mixed $highestBid = null): array
    {
        $lot = $market->lot;
        $quantity = $market->available_quantity !== null
            ? max((float) $market->available_quantity, 0)
            : max((float) ($market->quantity ?? 0) - (float) ($market->reserved_quantity ?? 0), 0);
        $price = (float) ($market->price_per_unit ?? 0);

        return [
            'id' => $market->id,
            'name' => $market->title,
            'lot_code' => $market->lot_code,
            'pricing_type' => $market->pricing_type ?? 'fixed',
            'status' => $market->status,
            'origin' => $market->origin ?: $lot?->origin,
            'region' => $lot?->region,
            'type' => $market->type,
            'grade' => $lot?->grade,
            'screen' => $lot?->screen,
            'process' => $market->process ?: $lot?->process,
            'quality_score' => $this->toFloatOrNull($market->quality_score),
            'quantity' => $quantity,
            'unit' => $market->unit ?? 'kg',
            'quantity_bags' => $lot?->quantity_bags,
            'currency' => $market->currency ?? 'USD',
            'price_per_unit' => $price,
            'total_price' => round($price * $quantity, 2),
            'highest_bid' => $highestBid !== null ? (float) $highestBid : null,
            'seller_name' => $market->user?->name,
            'delivery_location' => $market->delivery_location,
            'is_traceable' => $market->lot_id !== null,
        ];
    }

    /**
     * Shape a single market listing for its product profile page — pulls in
     * the underlying lot's batch/sensory/storage records when the listing
     * was posted from a tracked lot, for a fuller spec sheet.
     *
     * @return array<string, mixed>
     */
    public function show(Market $market): array
    {
        $market->loadMissing([
            'user',
            'lot.user',
            'lot.lotBatches.batch.user',
            'lot.lotBatches.batch.batchFarmCollections.farmCollection.farm.owners.user',
            'lot.storageProfile',
            'lot.blockchain',
            'lot.images',
            'images',
        ]);

        $lot = $market->lot;
        $batch = $lot?->batch;
        $storage = $lot?->storageProfile;
        $blockchain = $lot?->blockchain;

        // Reuse the traceability aggregation (already joins batches → farm
        // collections → farms → farmers) instead of re-walking the same
        // relations here, to surface real farm/harvest/supply-chain facts
        // for the product profile page.
        $trace = $lot ? $this->lots->traceabilityData($lot) : null;
        $primaryBatch = $trace['batches'][0] ?? null;
        $primaryFarm = $primaryBatch['farms'][0] ?? null;
        $primaryCollection = $primaryBatch['collections'][0] ?? null;
        $farmerCount = $trace['stats']['farmers'] ?? 0;
        $farmIds = collect($trace['farms'] ?? [])->pluck('id')->filter()->unique()->values()->all();

        $supplyChain = array_values(array_filter([
            ($primaryCollection['collection_date'] ?? null)
                ? ['label' => 'Harvest', 'date' => $primaryCollection['collection_date']]
                : null,
            ($primaryBatch['processing_date'] ?? null)
                ? ['label' => 'Processing', 'date' => $primaryBatch['processing_date']]
                : null,
            $market->created_at
                ? ['label' => 'Listed', 'date' => $market->created_at->format('d M Y')]
                : null,
        ]));

        $specs = array_filter([
            'grade' => $lot?->grade,
            'variety' => $batch?->variety,
            'screen' => $lot?->screen,
            'origin' => $lot?->origin,
            'region' => $lot?->region,
            'altitude' => $lot?->altitude,
            'moisture' => $this->toFloatOrNull($lot?->moisture),
            'year_of_harvest' => $lot?->year_of_harvest,
            'defects_percentage' => $this->toFloatOrNull($lot?->defects_percentage),
            'moisture_content' => $this->toFloatOrNull($batch?->moisture_content),
            'defect_count' => $batch?->defect_count,
            'drying_method' => $batch?->drying_method,
            'processing_date' => optional($batch?->processing_date)?->toDateString(),
            'packaging_type' => $lot?->packaging_type ?? $storage?->packaging_type,
            'net_weight_kg' => $this->toFloatOrNull($lot?->net_weight_kg ?? $storage?->net_weight_kg),
            'quantity_bags' => $lot?->quantity_bags ?? $storage?->quantity_bags,
            'bag_weight_kg' => $this->toFloatOrNull($lot?->bag_weight_kg ?? $storage?->bag_weight_kg),
            // `Lot::warehouse()` is a polymorphic relation, not a string column —
            // reading it directly here would leak a Warehouse model into this
            // array. `lot_storage_profiles.warehouse` is the real string field.
            'warehouse' => $storage?->warehouse,
        ], fn ($value) => $value !== null && $value !== '');

        // The lot's own acidity/body/flavor/aroma/aftertaste columns are the
        // live source of truth (metadata-slug dropdowns resolved to display
        // names) — traceabilityData() already resolved them onto $trace['lot'].
        $cupping = array_filter([
            'acidity' => $trace['lot']['acidity'] ?? null,
            'body' => $trace['lot']['body'] ?? null,
            'flavor' => $trace['lot']['flavor'] ?? null,
            'aroma' => $trace['lot']['aroma'] ?? null,
            'balance' => $trace['lot']['balance'] ?? null,
            'aftertaste' => $trace['lot']['aftertaste'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $marketAvgPrice = Market::query()
            ->where('status', 'live')
            ->where('metadata->type', $market->type)
            ->where('id', '!=', $market->id)
            ->avg('price_per_unit');

        $priceDeltaPct = $marketAvgPrice
            ? round((((float) $market->price_per_unit - $marketAvgPrice) / $marketAvgPrice) * 100, 1)
            : null;

        $sellerActiveListings = $market->user_id
            ? Market::where('user_id', $market->user_id)->where('status', 'live')->count()
            : null;

        $sellerCompletedTrades = $market->user_id
            ? Order::where('seller_id', $market->user_id)->where('status', 'delivered')->count()
            : null;

        return [
            'id' => $market->id,
            'lot_id' => $market->lot_id,
            'lot_code' => $market->lot_code,
            'name' => $market->title,
            'origin' => $market->origin,
            'type' => $market->type,
            'process' => $market->process ?? $batch?->processing_method,
            'quality_score' => $this->toFloatOrNull($market->quality_score),
            'quantity' => (float) ($market->quantity ?? 0),
            'available_quantity' => (float) ($market->available_quantity ?? 0),
            'unit' => $market->unit,
            'currency' => $market->currency,
            'price_per_kg' => (float) ($market->price_per_unit ?? 0),
            'pricing_type' => $market->pricing_type,
            'minimum_order_quantity' => $this->toFloatOrNull($market->minimum_order_quantity),
            'reserved_quantity' => $this->toFloatOrNull($market->reserved_quantity),
            'payment_terms' => $market->payment_terms,
            'delivery_terms' => $market->delivery_terms,
            'delivery_location' => $market->delivery_location,
            'delivery_method' => $market->delivery_method,
            'incoterm' => $market->incoterm,
            'dispatch' => $market->dispatch,
            'transport_arrangement' => $market->transport_arrangement,
            'insurance_arrangement' => $market->insurance_arrangement,
            'available_from' => $market->available_from,
            'demand' => $market->demand,
            'badges' => $market->badges ?? [],
            'target_market' => $market->target_market,
            'status' => $market->status,
            'is_featured' => (bool) $market->is_featured,
            'is_public' => (bool) $market->is_public,
            'notes' => $market->description ?: $lot?->description,
            'image' => $market->image,
            'images' => MarketImageResource::collection($market->images)->resolve(),
            'lot_image' => $lot?->image ? Storage::disk('public')->url($lot->image) : null,
            'lot_images' => $lot ? LotImageResource::collection($lot->images)->resolve() : [],
            'seller_name' => $market->user?->name,
            'created_at' => optional($market->created_at)?->toDateTimeString(),
            'specs' => $specs,
            'cupping' => $cupping ?: null,
            'market_avg_price_per_kg' => $marketAvgPrice ? round($marketAvgPrice, 2) : null,
            'price_delta_pct' => $priceDeltaPct,
            'batch_cup_score' => $this->toFloatOrNull($batch?->cup_score),
            'seller_active_listings' => $sellerActiveListings,
            'seller_completed_trades' => $sellerCompletedTrades,
            'is_traceable' => $market->lot_id !== null,
            'blockchain' => $blockchain ? [
                'network' => $blockchain->network,
                'hash' => $blockchain->hash,
                'block_number' => $blockchain->block_number,
                'confirmations' => $blockchain->confirmations,
                'status' => $blockchain->status,
                'committed_at' => optional($blockchain->committed_at)?->toDateTimeString(),
            ] : null,
            'farm' => $primaryFarm ? [
                'name' => $primaryFarm['name'],
                'district' => $primaryFarm['district'],
                'region' => $primaryFarm['region'],
                'country' => $primaryFarm['country'],
                'latitude' => $primaryFarm['latitude'],
                'longitude' => $primaryFarm['longitude'],
            ] : null,
            'farmer_count' => $farmerCount ?: null,
            'harvest_season' => $primaryCollection['harvest_season'] ?? null,
            'supply_chain' => $supplyChain ?: null,
            // All sustainability practices recorded across every farm behind
            // this lot's batches — combined for the Sustainability column.
            'sustainability_practices' => $this->sustainabilityPracticesForFarms($farmIds),
            // Every distinct farm behind this lot's batches — for the "Source
            // Farms" list, not just the primary one used for the map pin.
            'contributing_farms' => collect($trace['farms'] ?? [])->map(fn ($farm) => [
                'id' => $farm['id'],
                'name' => $farm['name'],
                'size_ha' => $farm['coffee_area_ha'],
                'location' => $farm['location'],
            ])->values()->all(),
        ];
    }

    /**
     * Null-safe cast — decimal-cast attributes surface as strings, and
     * absent relations surface as null; this keeps both sane as floats.
     */
    private function toFloatOrNull(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    /**
     * Collect the sustainability practices recorded across a set of farms,
     * resolved to their display names via the sustainability_practices_metadata
     * table.
     *
     * @param  array<int, mixed>  $farmIds
     * @return array<int, array<string, mixed>>
     */
    private function sustainabilityPracticesForFarms(array $farmIds): array
    {
        $farmIds = array_values(array_filter(array_map('intval', $farmIds)));

        if ($farmIds === []) {
            return [];
        }

        $practices = FarmSustainabilityPractice::query()
            ->whereIn('farm_id', $farmIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $names = SustainabilityPracticesMetadata::query()
            ->whereIn('slug', $practices->pluck('practice')->filter()->unique())
            ->pluck('name', 'slug');

        return $practices->map(fn (FarmSustainabilityPractice $practice): array => [
            'id' => $practice->id,
            'farm_id' => $practice->farm_id,
            'slug' => $practice->practice,
            'name' => $names->get($practice->practice) ?? ucwords(str_replace('_', ' ', (string) $practice->practice)),
            'description' => $practice->description,
        ])->values()->all();
    }

    /**
     * Build a plain-language market analysis from live listings — the
     * headline numbers, a breakdown by coffee type, origin, and demand
     * level, and a handful of simple, readable takeaways for stakeholders.
     *
     * @return array<string, mixed>
     */
    public function marketAnalysis(): array
    {
        $listings = $this->liveMarkets();
        $totalListings = $listings->count();

        if ($totalListings === 0) {
            return [
                'total_listings' => 0,
                'total_volume_kg' => 0,
                'average_price_per_kg' => null,
                'min_price_per_kg' => null,
                'max_price_per_kg' => null,
                'average_quality_score' => null,
                'types' => [],
                'origins' => [],
                'demand' => [],
                'insights' => [
                    'There are no live listings on the market yet — insights will appear here as soon as sellers start listing coffee.',
                ],
            ];
        }

        $totalVolume = (float) $listings->sum('quantity');
        $averagePrice = (float) $listings->avg('price_per_unit');
        $averageQuality = (float) $listings->avg('quality_score');

        $types = $listings->groupBy(fn (Market $m) => ucfirst($m->type ?? 'Unspecified'))
            ->map(fn (Collection $group, string $type): array => [
                'label' => $type,
                'count' => $group->count(),
                'share' => round(($group->count() / $totalListings) * 100, 1),
                'average_price' => round((float) $group->avg('price_per_unit'), 2),
                'total_volume_kg' => (float) $group->sum('quantity'),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $origins = $listings->groupBy(fn (Market $m) => ucfirst($m->origin ?? 'Unspecified'))
            ->map(fn (Collection $group, string $origin): array => [
                'label' => $origin,
                'count' => $group->count(),
                'total_volume_kg' => (float) $group->sum('quantity'),
                'average_price' => round((float) $group->avg('price_per_unit'), 2),
            ])
            ->sortByDesc('total_volume_kg')
            ->take(5)
            ->values()
            ->all();

        $demand = $listings->filter(fn (Market $m) => filled($m->demand))
            ->groupBy(fn (Market $m) => ucfirst($m->demand))
            ->map(fn (Collection $group, string $level): array => [
                'label' => $level,
                'count' => $group->count(),
                'share' => round(($group->count() / $totalListings) * 100, 1),
            ])
            ->values()
            ->all();

        $topType = collect($types)->first();
        $topOrigin = collect($origins)->first();

        $insights = array_filter([
            "There are {$totalListings} live " . str('listing')->plural($totalListings) . " on the market totaling " . number_format($totalVolume) . ' kg of coffee.',
            'The average price across all live listings is ' . number_format($averagePrice, 2) . ' per kg.',
            $averageQuality > 0 ? 'Listings average a quality score of ' . number_format($averageQuality, 1) . ' out of 100.' : null,
            $topType ? "{$topType['label']} is the most listed coffee type, making up {$topType['share']}% of the market." : null,
            $topOrigin ? "{$topOrigin['label']} leads by volume, with " . number_format($topOrigin['total_volume_kg']) . ' kg listed.' : null,
        ]);

        return [
            'total_listings' => $totalListings,
            'total_volume_kg' => $totalVolume,
            'average_price_per_kg' => round($averagePrice, 2),
            'min_price_per_kg' => (float) $listings->min('price_per_unit'),
            'max_price_per_kg' => (float) $listings->max('price_per_unit'),
            'average_quality_score' => $averageQuality > 0 ? round($averageQuality, 1) : null,
            'types' => $types,
            'origins' => $origins,
            'demand' => $demand,
            'insights' => array_values($insights),
        ];
    }

    /**
     * Surface coffee types where buyer demand is outpacing available
     * supply — a simple, real gap between each type's share of high-demand
     * listings and its share of total listings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function marketOpportunities(): array
    {
        $listings = $this->liveMarkets();
        $total = $listings->count();

        if ($total === 0) {
            return [];
        }

        return $listings->groupBy(fn (Market $m) => ucfirst($m->type ?? 'Unspecified'))
            ->map(function (Collection $group, string $type) use ($total): array {
                $count = $group->count();
                $share = $count / $total;
                $highDemandCount = $group->filter(fn (Market $m) => strtolower((string) $m->demand) === 'high')->count();
                $highDemandShare = $count > 0 ? $highDemandCount / $count : 0;

                return [
                    'type' => $type,
                    'listings' => $count,
                    'share' => round($share * 100, 1),
                    'high_demand_share' => round($highDemandShare * 100, 1),
                    'gap_score' => round(($highDemandShare - $share) * 100, 1),
                    'average_price' => round((float) $group->avg('price_per_unit'), 2),
                ];
            })
            ->filter(fn (array $row) => $row['gap_score'] > 0)
            ->sortByDesc('gap_score')
            ->take(4)
            ->values()
            ->all();
    }

    /**
     * Aggregate live listings by origin and destination market — the
     * clearest real proxy this app has for coffee trade flow volume.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tradeFlows(): array
    {
        return $this->liveMarkets()
            ->filter(fn (Market $m) => filled($m->origin) && filled($m->target_market))
            ->groupBy(fn (Market $m) => $m->origin . '|' . $m->target_market)
            ->map(function (Collection $group): array {
                $first = $group->first();

                return [
                    'origin' => $first->origin,
                    'destination' => $first->target_market,
                    'listings' => $group->count(),
                    'volume_kg' => (float) $group->sum('quantity'),
                    'average_price' => round((float) $group->avg('price_per_unit'), 2),
                ];
            })
            ->sortByDesc('volume_kg')
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * Rank the sellers currently competing for buyer attention on the live
     * market — listing count, volume, and average quality/price per seller.
     *
     * @return array<int, array<string, mixed>>
     */
    public function competitorLandscape(): array
    {
        $listings = Market::query()
            ->where('status', 'live')
            ->whereNotNull('user_id')
            ->with('user')
            ->get();

        if ($listings->isEmpty()) {
            return [];
        }

        return $listings->groupBy('user_id')
            ->map(function (Collection $group): array {
                $seller = $group->first()->user;

                return [
                    'name' => $seller?->name ?? 'Seller',
                    'listings' => $group->count(),
                    'volume_kg' => (float) $group->sum('quantity'),
                    'average_quality' => round((float) $group->avg('quality_score'), 1),
                    'average_price' => round((float) $group->avg('price_per_unit'), 2),
                ];
            })
            ->sortByDesc('volume_kg')
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * Real-data bundle for the public Exchange Snapshot page — scoped
     * entirely to Ugandan coffee. Every array here is derived from actual
     * live Market listings (and, for buyer-side demand, LotRequest rows),
     * never fabricated figures, so the page stays honest when the
     * underlying data is thin.
     *
     * @return array<string, mixed>
     */
    public function ugandaSnapshot(): array
    {
        $uganda = Market::query()
            ->where('status', 'live')
            ->where('metadata->origin', 'like', '%ganda%')
            ->with('lot.images')
            ->orderByDesc('created_at')
            ->get()
            // A handful of seeded records carry obviously invalid cupping
            // scores (e.g. 5/100, below any real SCA grading floor) — drop
            // those rather than surface broken data as a live benchmark.
            ->filter(fn (Market $m) => (float) ($m->quality_score ?? 0) >= 50)
            ->values();

        $allLive = $this->liveMarkets();
        $globalAvgPrice = (float) $allLive->avg('price_per_unit');
        $ugandaAvgPrice = $uganda->isNotEmpty() ? (float) $uganda->avg('price_per_unit') : 0.0;

        $regions = $this->ugandaRegions($uganda, $ugandaAvgPrice);
        $regionDirectory = $this->ugandaRegionDirectory($regions);

        $featured = $uganda->sortByDesc(fn (Market $m) => (float) ($m->quality_score ?? 0))
            ->take(4)
            ->map(fn (Market $m) => $this->shapeUgandaLot($m, $ugandaAvgPrice))
            ->values()
            ->all();

        $featuredIds = collect($featured)->pluck('id')->all();

        $offers = $uganda->reject(fn (Market $m) => in_array($m->id, $featuredIds, true))
            ->take(6)
            ->map(fn (Market $m) => $this->shapeUgandaOffer($m))
            ->values()
            ->all();

        $rfqs = LotRequest::with('user')
            ->where('quantity', '>', 1)
            ->latest()
            ->take(4)
            ->get()
            ->map(fn (LotRequest $r) => $this->shapeUgandaRfq($r))
            ->values()
            ->all();

        $ledgerEvents = $uganda->take(4)
            ->map(fn (Market $m) => [
                'tag' => 'LOT LISTED',
                'text' => $m->title.' listed from '.$this->regionLabel($m->origin),
                'meta' => $m->badges[0] ?? ucfirst((string) ($m->process ?? 'Uganda listing')),
                'time' => optional($m->created_at)->diffForHumans() ?? '—',
            ])
            ->values()
            ->all();

        $highDemandCount = $uganda->filter(fn (Market $m) => strtolower((string) $m->demand) === 'high')->count();

        return [
            'total_live' => $allLive->count(),
            'total_listings' => $uganda->count(),
            'total_volume_kg' => (float) $uganda->sum('available_quantity'),
            'average_price_per_kg' => $uganda->isNotEmpty() ? round($ugandaAvgPrice, 2) : null,
            'global_average_price_per_kg' => $allLive->isNotEmpty() ? round($globalAvgPrice, 2) : null,
            'average_quality_score' => $uganda->isNotEmpty() ? round((float) $uganda->avg('quality_score'), 1) : null,
            'high_demand_count' => $highDemandCount,
            'high_demand_share' => $uganda->isNotEmpty() ? round(($highDemandCount / $uganda->count()) * 100, 1) : 0.0,
            'open_rfq_count' => LotRequest::where('quantity', '>', 1)->count(),
            'regions' => $regions,
            'region_directory' => $regionDirectory,
            'featured' => $featured,
            'offers' => $offers,
            'rfqs' => $rfqs,
            'ledger_events' => $ledgerEvents,
        ];
    }

    /**
     * Group live Uganda listings by their district/region (the part of the
     * `origin` string before the country), with real per-region aggregates
     * — count, average price (and its real delta against the Uganda-wide
     * average), total volume, top badge, and the highest quality score
     * seen in that region. Used both for the benchmarks table and the
     * region explorer cards.
     *
     * @param  Collection<int, Market>  $uganda
     * @return array<int, array<string, mixed>>
     */
    private function ugandaRegions(Collection $uganda, float $ugandaAvgPrice): array
    {
        return $uganda->groupBy(fn (Market $m) => $this->regionLabel($m->origin))
            ->map(function (Collection $group, string $region) use ($ugandaAvgPrice): array {
                $avgPrice = (float) $group->avg('price_per_unit');
                $topListing = $group->sortByDesc(fn (Market $m) => (float) ($m->quality_score ?? 0))->first();

                return [
                    'region' => $region,
                    'listings' => $group->count(),
                    'average_price_per_kg' => round($avgPrice, 2),
                    'price_delta_pct' => $ugandaAvgPrice > 0 ? round((($avgPrice - $ugandaAvgPrice) / $ugandaAvgPrice) * 100, 1) : 0.0,
                    'volume_kg' => (float) $group->sum('available_quantity'),
                    'top_quality_score' => round((float) ($topListing?->quality_score ?? 0), 1),
                    'top_badge' => $topListing?->badges[0] ?? null,
                    'sample_title' => $topListing?->title,
                    'sample_process' => $topListing?->process,
                    'demand' => $this->dominantDemand($group),
                ];
            })
            ->sortByDesc('volume_kg')
            ->values()
            ->all();
    }

    /**
     * The canonical "Explore Uganda's Coffee Regions" directory — queried
     * from the coffee_growing_regions reference table (every active
     * Uganda row), not inferred from whichever listings happen to be live
     * right now. Each region is enriched with its real live-market stats
     * when any exist (matched by name against the already-computed
     * $marketRegions aggregates); a region with no live listings yet still
     * appears, with zeroed/empty stats rather than being hidden.
     *
     * @param  array<int, array<string, mixed>>  $marketRegions
     * @return array<int, array<string, mixed>>
     */
    private function ugandaRegionDirectory(array $marketRegions): array
    {
        $byName = collect($marketRegions)->keyBy(fn (array $r) => strtolower($r['region']));

        return CoffeeGrowingRegion::query()
            ->where('country', 'Uganda')
            ->where('status', 'active')
            ->orderBy('region')
            ->get()
            ->map(function (CoffeeGrowingRegion $growingRegion) use ($byName): array {
                $live = $byName->get(strtolower($growingRegion->region));

                return [
                    'region' => $growingRegion->region,
                    'listings' => $live['listings'] ?? 0,
                    'average_price_per_kg' => $live['average_price_per_kg'] ?? null,
                    'volume_kg' => $live['volume_kg'] ?? 0.0,
                    'top_badge' => $live['top_badge'] ?? null,
                    'demand' => $live['demand'] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The demand level (high/medium/low) with the most listings in a group
     * — used to give a region a single representative liquidity label.
     */
    private function dominantDemand(Collection $group): ?string
    {
        $counts = $group->countBy(fn (Market $m) => strtolower((string) $m->demand));
        unset($counts['']);

        return $counts->isEmpty() ? null : $counts->sortDesc()->keys()->first();
    }

    /**
     * The district/region portion of a "District, Country" origin string
     * (falls back to the whole string when there's no comma).
     */
    private function regionLabel(?string $origin): string
    {
        if (! $origin) {
            return 'Uganda';
        }

        return trim(explode(',', $origin)[0]);
    }

    /**
     * Shape a single Uganda listing for the Featured Lots grid.
     *
     * @return array<string, mixed>
     */
    private function shapeUgandaLot(Market $m, float $ugandaAvgPrice): array
    {
        $price = (float) ($m->price_per_unit ?? 0);

        return [
            'id' => $m->id,
            'code' => $m->lot_code ?? ('MKT-'.$m->id),
            'title' => $m->title,
            'region' => $this->regionLabel($m->origin),
            'process' => $m->process,
            'type' => $m->type,
            'quality_score' => round((float) ($m->quality_score ?? 0), 1),
            'badges' => array_slice($m->badges ?? [], 0, 3),
            'volume_kg' => (float) ($m->available_quantity ?? 0),
            'price_per_kg' => round($price, 2),
            'price_delta_pct' => $ugandaAvgPrice > 0 ? round((($price - $ugandaAvgPrice) / $ugandaAvgPrice) * 100, 1) : 0.0,
            'target_market' => $m->target_market,
        ];
    }

    /**
     * Shape a single Uganda listing for the Live Offers list.
     *
     * @return array<string, mixed>
     */
    private function shapeUgandaOffer(Market $m): array
    {
        return [
            'id' => $m->id,
            'code' => $m->lot_code ?? ('MKT-'.$m->id),
            'tag' => $m->target_market ? strtoupper($m->target_market).' MARKET' : 'DOMESTIC MARKET',
            'title' => $m->title,
            'sub' => $this->regionLabel($m->origin).' · '.ucfirst((string) ($m->process ?? 'Processed')),
            'incoterm' => $m->incoterm ?: 'Ex-Warehouse Uganda',
            'volume_kg' => (float) ($m->available_quantity ?? 0),
            'price_per_kg' => round((float) ($m->price_per_unit ?? 0), 2),
        ];
    }

    /**
     * Shape a single real buyer LotRequest for the Buyer RFQs list.
     *
     * @return array<string, mixed>
     */
    private function shapeUgandaRfq(LotRequest $r): array
    {
        $amount = (float) ($r->amount ?? 0);
        $quantity = (float) ($r->quantity ?? 0);

        return [
            'id' => $r->id,
            'code' => 'RFQ-'.str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'tag' => $r->status ? strtoupper($r->status) : 'OPEN FOR QUOTES',
            'title' => trim(($r->grade ?: '').' '.($r->crop_type ?: 'Coffee')),
            'buyer' => $r->user?->name ?? 'Verified institutional buyer',
            'origin' => $r->origin ?: 'Open origin',
            'destination' => $r->port ?: 'Destination to be confirmed',
            'incoterm' => $r->incoterm ?: 'To be agreed',
            'price_per_kg' => $quantity > 0 ? round($amount / $quantity, 2) : null,
            'quantity_kg' => $quantity,
        ];
    }
}
