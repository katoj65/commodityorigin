<?php

namespace App\Services;

use App\Models\Market;
use Illuminate\Database\Eloquent\Builder;

class CoffeeDiscoveryService
{
    public function __construct(private readonly MarketService $markets)
    {
    }

    /**
     * Search public, purchasable coffee listings and unclaimed seller offers.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function search(array $criteria, int $buyerId, int $limit = 10): array
    {
        $query = trim((string) ($criteria['query'] ?? ''));

        $candidates = Market::query()
            ->publiclyDiscoverable()
            ->with([
                'user:id,first_name,last_name',
                'user.businessProfile:id,user_id,business_name',
                'lot:id,user_id,lot_number,lot_name,origin,region,variety,grade,screen,process,status',
                'offers' => fn ($offers) => $offers
                    ->where('status', 'open')
                    ->whereNull('user_id'),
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

        return $candidates
            ->filter(fn (Market $market): bool => $this->markets->availableListingQuantity($market) > 0
                && (int) $market->user_id !== $buyerId)
            ->map(fn (Market $market): ?array => $this->match($market, $criteria))
            ->filter()
            ->sortByDesc('match_score')
            ->take(max(1, min($limit, 12)))
            ->values()
            ->map(function (array $result): array {
                unset($result['match_score']);

                return $result;
            })
            ->all();
    }

    /** @param array<string, mixed> $criteria
     *  @return array<string, mixed>|null
     */
    private function match(Market $market, array $criteria): ?array
    {
        $lot = $market->lot;
        $metadata = $market->metadata ?? [];
        $seller = $market->user?->businessProfile?->business_name
            ?: trim(implode(' ', array_filter([$market->user?->first_name, $market->user?->last_name])));
        $available = $this->markets->availableListingQuantity($market);
        $offers = $market->offers->filter(fn ($offer): bool => (float) $offer->quantity <= $available);
        $requestedCurrency = strtoupper((string) ($criteria['currency'] ?? ''));
        $pricedOffers = $requestedCurrency === ''
            ? $offers
            : $offers->filter(fn ($offer): bool => strtoupper((string) $offer->currency) === $requestedCurrency);
        $bestOffer = $pricedOffers->sortBy('unit_price')->first();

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
            'incoterm' => $bestOffer?->incoterm ?? $market->incoterm,
            'delivery_destination' => $market->delivery_location ?? ($metadata['target_market'] ?? null),
            'pricing_basis' => $market->pricing_type,
        ];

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
        $actual['currency'] = $bestOffer?->currency ?? $market->currency;
        $requested = collect($criteriaMap)->filter(fn (string $field, string $key): bool => filled($criteria[$key] ?? null));
        $matches = 0;
        $evaluated = 0;

        foreach ($requested as $key => $field) {
            $wanted = trim((string) $criteria[$key]);
            $value = $actual[$field];
            $evaluated++;
            if ($value !== null && $value !== '' && str_contains(mb_strtolower((string) $value), mb_strtolower($wanted))) {
                $matches++;
            }
        }

        $quantityRequested = is_numeric($criteria['minimum_quantity'] ?? null) ? (float) $criteria['minimum_quantity'] : null;
        if ($quantityRequested !== null) {
            $evaluated++;
            $requestedKg = $this->quantityInKg($quantityRequested, (string) ($criteria['quantity_unit'] ?? $market->unit));
            $availableKg = $this->quantityInKg($available, (string) $market->unit);
            if ($requestedKg !== null && $availableKg !== null && $availableKg >= $requestedKg) {
                $matches++;
            }
        }

        $maximumPrice = is_numeric($criteria['maximum_price'] ?? null) ? (float) $criteria['maximum_price'] : null;
        $price = $bestOffer?->unit_price ?? $market->price_per_unit;
        if ($maximumPrice !== null) {
            $evaluated++;
            $priceMatchesListing = $price !== null
                && (float) $price <= $maximumPrice
                && ($requestedCurrency === '' || strtoupper((string) $market->currency) === $requestedCurrency);
            $priceMatchesOffer = $pricedOffers->contains(fn ($offer): bool => (float) $offer->unit_price <= $maximumPrice);
            if ($priceMatchesListing || $priceMatchesOffer) {
                $matches++;
            }
        }

        if ($requested->isNotEmpty() || $quantityRequested !== null || $maximumPrice !== null) {
            if ($matches === 0) {
                return null;
            }
            $score = (int) round(($matches / max($evaluated, 1)) * 100);
            $label = $score === 100 ? 'exact' : ($score >= 60 ? 'strong' : 'alternative');
        } else {
            $score = 0;
            $label = 'alternative';
        }

        return [
            'match' => $label,
            'match_score' => $score,
            'listing_reference' => $market->lot_code ?? ('MARKET-'.$market->id),
            'listing_id' => $market->id,
            'listing_url' => route('market.show', $market),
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
            'listing_price' => $market->price_per_unit,
            'listing_currency' => $market->currency,
            'pricing_basis' => $actual['pricing_basis'],
            'incoterm' => $actual['incoterm'],
            'delivery_destination' => $actual['delivery_destination'],
            'delivery_terms' => $market->delivery_terms,
            'offers' => $offers->map(fn ($offer): array => [
                'reference' => $offer->offer_number,
                'status' => $offer->status,
                'quantity' => (float) $offer->quantity,
                'unit_price' => (float) $offer->unit_price,
                'currency' => $offer->currency,
                'incoterm' => $offer->incoterm,
            ])->values()->all(),
        ];
    }

    private function quantityInKg(float $quantity, string $unit): ?float
    {
        return match (mb_strtolower(trim($unit))) {
            'kg', 'kgs', 'kilogram', 'kilograms' => $quantity,
            'mt', 'tonne', 'tonnes', 'metric ton', 'metric tons' => $quantity * 1000,
            default => null,
        };
    }
}
