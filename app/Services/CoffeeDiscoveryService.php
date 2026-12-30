<?php

namespace App\Services;

use App\Models\Market;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CoffeeDiscoveryService
{
    public function __construct(
        private readonly MarketService $markets,
        private readonly AiChatPerformanceMetrics $performance,
    ) {
    }

    /**
     * Search public eligible coffee listings and unclaimed seller offers.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function search(array $criteria, int $buyerId, int $limit = 15): array
    {
        $query = trim((string) ($criteria['query'] ?? ''));
        $listingIds = collect($criteria['listing_ids'] ?? [])
            ->filter(fn ($id): bool => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->take(12)
            ->values()
            ->all();
        $buyerCanBuy = User::query()->whereKey($buyerId)->first()?->canBuyCoffee() ?? false;

        $candidateFetchStartedAt = hrtime(true);
        $candidates = Market::query()
            ->select([
                'id', 'user_id', 'lot_id', 'title', 'metadata', 'unit',
                'quantity', 'reserved_quantity', 'available_quantity', 'price_per_unit',
                'minimum_order_quantity', 'currency', 'pricing_type', 'incoterm',
                'delivery_location', 'delivery_terms', 'status', 'is_public',
            ])
            ->publiclyDiscoverable()
            ->when($listingIds !== [], fn (Builder $markets): Builder => $markets->whereIn('markets.id', $listingIds))
            ->where(fn (Builder $listings): Builder => $listings
                ->whereNull('metadata->demo_data')
                ->orWhere('metadata->demo_data', false))
            ->with([
                'user:id,first_name,last_name',
                'user.businessProfile:id,user_id,business_name',
                'lot:id,user_id,lot_number,lot_name,origin,region,variety,grade,screen,process,status',
                'offers' => fn ($offers) => $offers
                    ->where('status', 'open')
                    ->whereNull('user_id')
                    ->select(['id', 'market_id', 'offer_number', 'quantity', 'unit_price', 'currency', 'incoterm', 'status', 'user_id']),
            ])
            ->when($query !== '', fn (Builder $markets) => $markets->where(function (Builder $matches) use ($query): void {
                $term = '%'.$query.'%';
                $matches->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('metadata->type', 'like', $term)
                    ->orWhere('metadata->origin', 'like', $term)
                    ->orWhere('metadata->region', 'like', $term)
                    ->orWhere('metadata->variety', 'like', $term)
                    ->orWhere('metadata->grade', 'like', $term)
                    ->orWhere('metadata->process', 'like', $term)
                    ->orWhereHas('offers', fn ($offers) => $offers
                        ->where('status', 'open')
                        ->whereNull('user_id')
                        ->where(fn ($offerFields) => $offerFields
                            ->where('offer_number', 'like', $term)
                            ->orWhere('crop_type', 'like', $term)
                            ->orWhere('variety', 'like', $term)
                            ->orWhere('grade', 'like', $term)
                            ->orWhere('incoterm', 'like', $term)))
                    ->orWhereHas('lot', fn (Builder $lot) => $lot->where('lot_number', 'like', $term)
                        ->orWhere('lot_name', 'like', $term)
                        ->orWhere('origin', 'like', $term)
                        ->orWhere('region', 'like', $term)
                        ->orWhere('variety', 'like', $term)
                        ->orWhere('grade', 'like', $term)
                        ->orWhere('process', 'like', $term));
            }))
            ->latest('id')
            ->limit(100)
            ->get();

        $this->performance->recordStage('discovery_candidate_fetch', (hrtime(true) - $candidateFetchStartedAt) / 1e6);
        $this->performance->recordCount('discovery_candidates', $candidates->count());

        $rankingStartedAt = hrtime(true);
        $results = $candidates
            ->map(fn (Market $market): ?array => $this->match($market, $criteria, $buyerId, $buyerCanBuy))
            ->filter()
            ->sortByDesc('match_score')
            ->take(max(1, min($limit, 25)))
            ->values()
            ->all();

        $this->performance->recordStage('discovery_filter_rank', (hrtime(true) - $rankingStartedAt) / 1e6);
        $this->performance->recordCount('discovery_returned', count($results));

        return $results;
    }

    /**
     * Revalidate a bounded set of selected listing IDs through the same public
     * eligibility and matching rules used for normal coffee discovery.
     *
     * @param  array<int, int|string>  $listingIds
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function searchByListingIds(array $listingIds, int $buyerId, array $criteria = []): array
    {
        $ids = collect($listingIds)
            ->filter(fn ($id): bool => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->take(12)
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        $criteria['listing_ids'] = $ids;

        return $this->search($criteria, $buyerId, count($ids));
    }

    /**
     * Resolve public listing references and then revalidate them with the same
     * eligibility rules used by normal discovery.
     *
     * @param  array<int, string>  $references
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function searchByListingReferences(array $references, int $buyerId, array $criteria = []): array
    {
        $references = collect($references)
            ->filter(fn ($reference): bool => is_string($reference) && trim($reference) !== '')
            ->map(fn (string $reference): string => trim($reference))
            ->unique(fn (string $reference): string => mb_strtolower($reference))
            ->take(3)
            ->values()
            ->all();

        if ($references === []) {
            return [];
        }

        $listingIds = Market::query()
            ->publiclyDiscoverable()
            ->whereHas('lot', fn (Builder $lots): Builder => $lots->whereIn('lot_number', $references))
            ->limit(3)
            ->pluck('markets.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $this->searchByListingIds($listingIds, $buyerId, $criteria);
    }

    /** @param array<string, mixed> $criteria
     *  @return array<string, mixed>|null
     */
    private function match(Market $market, array $criteria, int $buyerId, bool $buyerCanBuy): ?array
    {
        $query = trim((string) ($criteria['query'] ?? ''));
        $lot = $market->lot;
        $metadata = $market->metadata ?? [];
        $seller = $market->user?->businessProfile?->business_name
            ?: trim(implode(' ', array_filter([$market->user?->first_name, $market->user?->last_name])));
        $available = $this->markets->availableListingQuantity($market);
        $offers = $market->offers->filter(fn ($offer): bool => (float) $offer->quantity > 0 && (float) $offer->quantity <= $available);
        $requestedCurrency = strtoupper((string) ($criteria['currency'] ?? ''));
        $requestedPriceUnit = filled($criteria['price_unit'] ?? null) ? (string) $criteria['price_unit'] : null;

        $actual = [
            'coffee_type' => $metadata['type'] ?? null,
            'origin_country' => $metadata['origin'] ?? $lot?->origin,
            'region' => $metadata['region'] ?? $lot?->region,
            'variety' => $metadata['variety'] ?? $lot?->variety,
            'grade' => $metadata['grade'] ?? $lot?->grade,
            'screen_size' => $metadata['screen_size'] ?? $lot?->screen,
            'processing_method' => $metadata['process'] ?? $lot?->process,
            'farm_name' => $metadata['farm'] ?? null,
            'seller_name' => $seller !== '' ? $seller : null,
            'incoterm' => $market->incoterm,
            'delivery_destination' => $market->delivery_location ?? ($metadata['target_market'] ?? null),
            'pricing_basis' => $market->pricing_type,
        ];

        // When multiple offer fields are requested, require one linked offer to
        // satisfy the combined terms instead of combining attributes across offers.
        $matchingOfferForCriteria = $offers->first(function ($offer) use ($criteria, $requestedCurrency, $requestedPriceUnit, $market): bool {
            if (filled($criteria['incoterm'] ?? null)
                && ! str_contains(mb_strtolower((string) $offer->incoterm), mb_strtolower((string) $criteria['incoterm']))) {
                return false;
            }
            if (filled($criteria['currency'] ?? null)
                && strtoupper((string) $offer->currency) !== $requestedCurrency) {
                return false;
            }
            if (is_numeric($criteria['maximum_price'] ?? null)
                && ($requestedCurrency === ''
                    || ($requestedPriceUnit !== null && ! $this->sameQuantityUnit($requestedPriceUnit, (string) $market->unit))
                    || (float) $offer->unit_price > (float) $criteria['maximum_price'])) {
                return false;
            }

            return true;
        });

        $criteriaMap = [
            'coffee_type' => 'coffee_type',
            'origin_country' => 'origin_country',
            'region' => 'region',
            'variety' => 'variety',
            'grade' => 'grade',
            'screen_size' => 'screen_size',
            'processing_method' => 'processing_method',
            'farm_name' => 'farm_name',
            'seller_name' => 'seller_name',
            'incoterm' => 'incoterm',
            'delivery_destination' => 'delivery_destination',
            'pricing_basis' => 'pricing_basis',
            'currency' => 'currency',
        ];
        $requested = collect($criteriaMap)->filter(fn (string $field, string $key): bool => filled($criteria[$key] ?? null));
        $matches = 0;
        $evaluated = 0;
        $weightedScore = 0.0;
        $totalWeight = 0.0;
        $requirements = [];

        foreach ($requested as $key => $field) {
            $wanted = trim((string) $criteria[$key]);
            $value = $key === 'currency' ? $market->currency : $actual[$field];
            $matchedByOffer = in_array($key, ['incoterm', 'currency'], true)
                && $matchingOfferForCriteria !== null
                && str_contains(
                    mb_strtolower((string) ($key === 'currency' ? $matchingOfferForCriteria->currency : $matchingOfferForCriteria->incoterm)),
                    mb_strtolower($wanted),
                );
            $matched = ($value !== null && $value !== '' && str_contains(mb_strtolower((string) $value), mb_strtolower($wanted)))
                || $matchedByOffer;
            $evaluated++;
            if ($matched) {
                $matches++;
            }
            $weight = $this->relevanceWeight($key);
            $weightedScore += $weight * ($matched ? 1 : $this->specificationSimilarity($key, $wanted, $value));
            $totalWeight += $weight;
            $requirements[] = [
                'key' => $key,
                'label' => $this->requirementLabel($key),
                'requested' => $wanted,
                'actual' => $matchedByOffer && ! ($value !== null && str_contains(mb_strtolower((string) $value), mb_strtolower($wanted)))
                    ? 'Linked offer term'
                    : $value,
                'matched' => $matched,
                'relevance_score' => (int) round(($matched ? 1 : $this->specificationSimilarity($key, $wanted, $value)) * 100),
            ];
        }

        $quantityRequested = is_numeric($criteria['minimum_quantity'] ?? null) ? (float) $criteria['minimum_quantity'] : null;
        if ($quantityRequested !== null) {
            $evaluated++;
            $requestedKg = $this->quantityInKg($quantityRequested, (string) ($criteria['quantity_unit'] ?? $market->unit));
            $availableKg = $this->quantityInKg($available, (string) $market->unit);
            $quantityMatched = $requestedKg !== null && $availableKg !== null && $availableKg >= $requestedKg;
            if ($quantityMatched) {
                $matches++;
            }
            $quantitySimilarity = $requestedKg !== null && $requestedKg > 0 && $availableKg !== null
                ? min(1, $availableKg / $requestedKg)
                : ($requestedKg === 0 && $availableKg !== null ? 1 : 0);
            $quantityWeight = $this->relevanceWeight('minimum_quantity');
            $weightedScore += $quantityWeight * ($quantityMatched ? 1 : $quantitySimilarity);
            $totalWeight += $quantityWeight;
            $requirements[] = [
                'key' => 'minimum_quantity',
                'label' => 'Available quantity',
                'requested' => $quantityRequested.' '.($criteria['quantity_unit'] ?? $market->unit),
                'actual' => $available.' '.$market->unit,
                'matched' => $quantityMatched,
                'relevance_score' => (int) round(($quantityMatched ? 1 : $quantitySimilarity) * 100),
            ];
        }

        $maximumPrice = is_numeric($criteria['maximum_price'] ?? null) ? (float) $criteria['maximum_price'] : null;
        $listingPriceMatched = false;
        $matchingOffer = null;
        if ($maximumPrice !== null) {
            $evaluated++;
            $listingPriceMatched = $requestedCurrency !== ''
                && ($requestedPriceUnit === null || $this->sameQuantityUnit($requestedPriceUnit, (string) $market->unit))
                && $market->price_per_unit !== null
                && strtoupper((string) $market->currency) === $requestedCurrency
                && (float) $market->price_per_unit <= $maximumPrice;
            $matchingOffer = $matchingOfferForCriteria;
            $priceMatched = $listingPriceMatched || $matchingOffer !== null;
            if ($priceMatched) {
                $matches++;
            }
            $priceComparable = $requestedCurrency !== ''
                && ($requestedPriceUnit === null || $this->sameQuantityUnit($requestedPriceUnit, (string) $market->unit))
                && $market->price_per_unit !== null
                && strtoupper((string) $market->currency) === $requestedCurrency;
            $listingPriceSimilarity = $priceComparable
                ? ((float) $market->price_per_unit <= $maximumPrice
                    ? 1.0
                    : ($maximumPrice > 0 && (float) $market->price_per_unit > 0
                        ? min(1, $maximumPrice / (float) $market->price_per_unit)
                        : 0.0))
                : 0.0;
            $priceSimilarity = $priceMatched ? 1.0 : $listingPriceSimilarity;
            $priceWeight = $this->relevanceWeight('maximum_price');
            $weightedScore += $priceWeight * $priceSimilarity;
            $totalWeight += $priceWeight;
            $requirements[] = [
                'key' => 'maximum_price',
                'label' => 'Budget',
                'requested' => $requestedCurrency !== ''
                    ? $requestedCurrency.' '.$maximumPrice.($requestedPriceUnit ? ' per '.$requestedPriceUnit : ' per '.$market->unit)
                    : 'Currency not specified: '.$maximumPrice,
                'actual' => $listingPriceMatched
                    ? 'Listing asking price: '.$market->currency.' '.$market->price_per_unit.' per '.$market->unit
                    : ($matchingOffer
                        ? 'Offer '.$matchingOffer->offer_number.': '.$matchingOffer->currency.' '.$matchingOffer->unit_price.' per '.$market->unit
                        : 'Listing asking price: '.($market->currency ?: 'currency not specified').' '.($market->price_per_unit ?? 'not specified').' per '.$market->unit),
                'matched' => $priceMatched,
                'relevance_score' => (int) round($priceSimilarity * 100),
            ];
        }

        if ($query !== '') {
            $evaluated++;
            $matches++;
            $requirements[] = [
                'key' => 'query',
                'label' => 'Text search',
                'requested' => $query,
                'actual' => 'Matched marketplace record',
                'matched' => true,
                'relevance_score' => 100,
            ];
            $queryWeight = $this->relevanceWeight('query');
            $weightedScore += $queryWeight;
            $totalWeight += $queryWeight;
        }

        if ($evaluated === 0 && ! empty($criteria['listing_ids'])) {
            $evaluated = 1;
            $matches = 1;
            $requirements[] = [
                'key' => 'selected_listing',
                'label' => 'Selected listing',
                'requested' => 'Current eligibility',
                'actual' => 'Currently eligible',
                'matched' => true,
                'relevance_score' => 100,
            ];
            $weightedScore = 100;
            $totalWeight = 100;
        }

        if ($evaluated === 0 || $matches === 0) {
            return null;
        }

        $score = $totalWeight > 0 ? (int) round(($weightedScore / $totalWeight) * 100) : 0;
        $exact = $matches === $evaluated;
        $label = $exact ? 'exact' : 'alternative';
        $unmetRequirements = collect($requirements)
            ->reject(fn (array $requirement): bool => $requirement['matched'])
            ->map(fn (array $requirement): string => $requirement['label'].': requested '.$requirement['requested'].', recorded '.($requirement['actual'] === null || $requirement['actual'] === '' ? 'not specified' : $requirement['actual']))
            ->values()
            ->all();

        $purchaseEligibility = $this->markets->purchaseEligibility($market, $buyerId);
        $isOwnListing = (int) $market->user_id === $buyerId;

        return [
            'match' => $label,
            'match_score' => $score,
            'requirements' => $requirements,
            'matched_requirements' => collect($requirements)
                ->filter(fn (array $requirement): bool => $requirement['matched'])
                ->map(fn (array $requirement): array => [
                    'label' => $requirement['label'],
                    'actual' => $requirement['actual'],
                ])
                ->values()
                ->all(),
            'unmet_requirements' => $unmetRequirements,
            'listing_reference' => $market->lot_code ?? ('MARKET-'.$market->id),
            'listing_id' => $market->id,
            'listing_url' => rtrim((string) config('app.url'), '/').route('market.show', $market, false),
            'title' => $market->title,
            'seller' => $actual['seller_name'],
            'coffee_type' => $actual['coffee_type'],
            'origin_country' => $actual['origin_country'],
            'region' => $actual['region'],
            'farm' => $actual['farm_name'],
            'variety' => $actual['variety'],
            'grade' => $actual['grade'],
            'screen_size' => $actual['screen_size'],
            'processing_method' => $actual['processing_method'],
            'available_quantity' => $available,
            'unit' => $market->unit,
            'minimum_order_quantity' => $market->minimum_order_quantity,
            'listing_price' => $market->price_per_unit,
            'listing_currency' => $market->currency,
            'pricing_basis' => $actual['pricing_basis'],
            'incoterm' => $actual['incoterm'],
            'delivery_destination' => $actual['delivery_destination'],
            'delivery_terms' => $market->delivery_terms,
            'is_own_listing' => $isOwnListing,
            'can_buy' => ! $isOwnListing && $exact && $buyerCanBuy && $purchaseEligibility['can_buy'],
            'can_request_sample' => ! $isOwnListing && $buyerCanBuy,
            'offers' => $offers->map(fn ($offer): array => [
                'id' => $offer->id,
                'reference' => $offer->offer_number,
                'status' => $offer->status,
                'quantity' => (float) $offer->quantity,
                'unit_price' => (float) $offer->unit_price,
                'currency' => $offer->currency,
                'incoterm' => $offer->incoterm,
                'can_express_interest' => ! $isOwnListing && $buyerCanBuy
                    && in_array($offer->status, ['open', 'pending'], true)
                    && ($offer->user_id === null || (int) $offer->user_id === (int) $market->user_id),
            ])->values()->all(),
        ];
    }

    private function relevanceWeight(string $key): int
    {
        return match ($key) {
            'coffee_type' => 50,
            'grade' => 20,
            'origin_country' => 15,
            'processing_method' => 12,
            'minimum_quantity', 'maximum_price' => 15,
            'screen_size', 'region', 'variety' => 8,
            'delivery_destination', 'incoterm' => 10,
            'seller_name', 'farm_name', 'pricing_basis', 'currency' => 5,
            'query' => 8,
            default => 5,
        };
    }

    private function specificationSimilarity(string $key, string $requested, mixed $actual): float
    {
        if (! is_string($actual) || trim($actual) === '') {
            return 0;
        }

        // These values are categorical; fuzzy text similarity would make an
        // unrelated currency or trade term look commercially close.
        if (in_array($key, ['currency', 'incoterm', 'pricing_basis'], true)) {
            return 0;
        }

        $requested = mb_strtolower(trim($requested));
        $actual = mb_strtolower(trim($actual));
        similar_text($requested, $actual, $similarity);

        return max(0, min(1, $similarity / 100));
    }

    private function requirementLabel(string $key): string
    {
        return match ($key) {
            'coffee_type' => 'Coffee type',
            'origin_country' => 'Origin',
            'region' => 'Region',
            'variety' => 'Variety',
            'grade' => 'Grade',
            'screen_size' => 'Screen size',
            'processing_method' => 'Processing',
            'farm_name' => 'Farm',
            'seller_name' => 'Seller',
            'incoterm' => 'Incoterm',
            'delivery_destination' => 'Delivery destination',
            'pricing_basis' => 'Price basis',
            'currency' => 'Currency',
            default => ucwords(str_replace('_', ' ', $key)),
        };
    }

    private function quantityInKg(float $quantity, string $unit): ?float
    {
        return match (mb_strtolower(trim($unit))) {
            'kg', 'kgs', 'kilogram', 'kilograms' => $quantity,
            'mt', 'tonne', 'tonnes', 'metric ton', 'metric tons' => $quantity * 1000,
            default => null,
        };
    }

    private function sameQuantityUnit(string $left, string $right): bool
    {
        return $this->normalizedQuantityUnit($left) === $this->normalizedQuantityUnit($right);
    }

    private function normalizedQuantityUnit(string $unit): string
    {
        return match (mb_strtolower(trim($unit))) {
            'kg', 'kgs', 'kilogram', 'kilograms' => 'kg',
            'mt', 'mts', 'ton', 'tons', 'tonne', 'tonnes', 'metric ton', 'metric tons' => 'tonnes',
            default => mb_strtolower(trim($unit)),
        };
    }
}
