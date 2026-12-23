<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\CropVarietyMetadata;
use App\Models\LotRequest;
use App\Models\Market;
use App\Models\Offer;
use App\Models\OfferProposal;
use App\Services\LotRequestActivityService;
use App\Services\BuyerRequestWorkflowService;
use App\Services\MarketService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OffersController extends Controller
{
    public function __construct(
        private readonly MarketService $markets,
        private readonly LotRequestActivityService $requestActivity,
        private readonly BuyerRequestWorkflowService $buyerRequests,
    )
    {
    }

    public function index(Request $request): Response
    {
        $joinedOffers = DB::table('offers as offers')
            ->leftJoin('markets as markets', 'markets.id', '=', 'offers.market_id')
            ->leftJoin('users as buyers', 'buyers.id', '=', 'offers.user_id')
            ->leftJoin('users as sellers', 'sellers.id', '=', 'markets.user_id')
            ->where('offers.status', 'pending');

        $totals = (clone $joinedOffers)
            ->selectRaw("COUNT(*) as offer_count, SUM(CASE WHEN LOWER(offers.crop_type) = 'arabica' THEN 1 ELSE 0 END) as arabica_count, SUM(CASE WHEN LOWER(offers.crop_type) = 'robusta' THEN 1 ELSE 0 END) as robusta_count, COUNT(DISTINCT JSON_EXTRACT(markets.metadata, '$.origin')) as origin_count")
            ->first();

        $offerColumns = [
            'offers.id', 'offers.offer_number', 'offers.crop_type', 'offers.variety', 'offers.grade',
            'offers.quantity', 'offers.unit_price', 'offers.total_amount', 'offers.currency', 'offers.incoterm',
            'offers.notes', 'offers.status', 'offers.updated_at', 'offers.market_id',
            'markets.title as market_title', 'markets.unit as market_unit', 'markets.metadata as market_metadata',
            'buyers.first_name as buyer_first_name', 'buyers.last_name as buyer_last_name',
            'sellers.first_name as seller_first_name', 'sellers.last_name as seller_last_name',
        ];

        $shapeOffer = function (object $offer): array {
            $marketMetadata = is_array($offer->market_metadata)
                ? $offer->market_metadata
                : (json_decode((string) $offer->market_metadata, true) ?: []);

            return [
                'id' => $offer->id,
                'reference' => $offer->offer_number ?: 'Offer #'.$offer->id,
                'coffee' => trim(implode(' ', array_filter([$offer->crop_type, $offer->variety, $offer->grade]))) ?: 'Coffee offer',
                'type' => $offer->crop_type,
                'origin' => $marketMetadata['origin'] ?? null,
                'grade' => $offer->grade,
                'quantity' => (float) $offer->quantity,
                'unit' => $offer->market_unit ?: 'kg',
                'unit_price' => (float) $offer->unit_price,
                'total_amount' => (float) $offer->total_amount,
                'currency' => $offer->currency,
                'incoterm' => $offer->incoterm,
                'buyer' => trim(($offer->buyer_first_name ?? '').' '.($offer->buyer_last_name ?? '')) ?: 'Buyer not recorded',
                'seller' => trim(($offer->seller_first_name ?? '').' '.($offer->seller_last_name ?? '')) ?: 'Seller not recorded',
                'status' => $offer->status,
                'notes' => $offer->notes,
                'market' => $offer->market_title ?: ($offer->market_id ? 'Listing #'.$offer->market_id : 'Listing not linked'),
                'submitted_at' => $offer->updated_at ? \Illuminate\Support\Carbon::parse($offer->updated_at)->toIso8601String() : null,
            ];
        };

        $offers = (clone $joinedOffers)
            ->select($offerColumns)
            ->orderByDesc('offers.created_at')
            ->orderByDesc('offers.id')
            ->paginate(12)
            ->withQueryString()
            ->through($shapeOffer);

        $recommendedOffers = (clone $joinedOffers)
            ->select($offerColumns)
            ->orderByDesc('offers.created_at')
            ->orderByDesc('offers.id')
            ->limit(4)
            ->get()
            ->map($shapeOffer)
            ->values();

        $recentCutoff = now()->subDays(7);
        $insightRows = (clone $joinedOffers)
            ->select([
                'offers.id', 'offers.crop_type', 'offers.grade', 'offers.created_at as offer_created_at',
                'offers.market_id', 'markets.price_per_unit', 'markets.metadata as market_metadata',
            ])
            ->get()
            ->map(function (object $row): object {
                $row->market_metadata = is_array($row->market_metadata)
                    ? $row->market_metadata
                    : (json_decode((string) $row->market_metadata, true) ?: []);

                return $row;
            });

        $recentOffers = $insightRows->filter(fn (object $row): bool => $row->offer_created_at
            && \Illuminate\Support\Carbon::parse($row->offer_created_at)->greaterThanOrEqualTo($recentCutoff));
        $recentlyChangedPriceMarketIds = [];
        $approachingExpiryMarketIds = [];
        $recentOrigins = [];
        $recentGrades = [];
        $preferenceData = data_get($request->user()?->profile?->trading_preferences, 'buyer', []);

        $normalizePreferences = static fn (mixed $values): array => array_values(array_unique(array_filter(array_map(
            static fn (mixed $value): string => strtolower(trim((string) $value)),
            is_array($values) ? $values : [],
        ))));

        $preferredTypes = $normalizePreferences(data_get($preferenceData, 'coffee_types', []));
        $preferredOrigins = $normalizePreferences(data_get($preferenceData, 'preferred_origins', []));
        $preferredGrades = $normalizePreferences(data_get($preferenceData, 'grades', []));
        $hasBuyerPreferences = $preferredTypes !== [] || $preferredOrigins !== [] || $preferredGrades !== [];

        $matchingPreferenceMarketIds = $hasBuyerPreferences
            ? $insightRows->filter(function (object $row) use ($preferredTypes, $preferredOrigins, $preferredGrades): bool {
                $origin = strtolower(trim((string) data_get($row->market_metadata, 'origin', '')));
                $type = strtolower(trim((string) $row->crop_type));
                $grade = strtolower(trim((string) $row->grade));

                return ($preferredTypes === [] || in_array($type, $preferredTypes, true))
                    && ($preferredOrigins === [] || in_array($origin, $preferredOrigins, true))
                    && ($preferredGrades === [] || in_array($grade, $preferredGrades, true));
            })->pluck('market_id')->filter()->unique()->count()
            : null;

        foreach ($insightRows as $row) {
            $metadata = $row->market_metadata;
            $marketId = (int) ($row->market_id ?? 0);
            $expiry = data_get($metadata, 'offer_expires_at');

            if ($marketId && $expiry && $expiry >= now()->toDateString() && $expiry <= now()->addDays(7)->toDateString()) {
                $approachingExpiryMarketIds[$marketId] = true;
            }

            $currentPrice = is_numeric($row->price_per_unit) ? (float) $row->price_per_unit : null;
            foreach ((array) data_get($metadata, 'commercial_terms_history', []) as $history) {
                $previousPrice = data_get($history, 'terms.price_per_unit');
                $changedAt = data_get($history, 'changed_at');
                if ($marketId && $currentPrice !== null && is_numeric($previousPrice) && $changedAt
                    && \Illuminate\Support\Carbon::parse($changedAt)->greaterThanOrEqualTo($recentCutoff)
                    && abs($currentPrice - (float) $previousPrice) >= 0.005) {
                    $recentlyChangedPriceMarketIds[$marketId] = true;
                    break;
                }
            }
        }

        foreach ($recentOffers as $row) {
            $origin = trim((string) data_get($row->market_metadata, 'origin', ''));
            $grade = trim((string) $row->grade);
            if ($origin !== '') {
                $recentOrigins[strtolower($origin)] = $origin;
            }
            if ($grade !== '') {
                $recentGrades[strtolower($grade)] = $grade;
            }
        }

        $marketIds = $insightRows->pluck('market_id')->filter()->unique()->values();
        $sufficientQuantityCount = Market::query()
            ->whereIn('id', $marketIds)
            ->with('lot')
            ->get(['id', 'lot_id', 'user_id', 'status', 'is_public', 'available_quantity', 'quantity', 'reserved_quantity', 'minimum_order_quantity', 'metadata'])
            ->filter(function (Market $market): bool {
                if (! $this->isAvailableOffer($market)) {
                    return false;
                }

                $available = $this->markets->availableListingQuantity($market);
                $minimum = (float) ($market->minimum_order_quantity ?? 0);

                return $available > 0 && $available >= $minimum;
            })
            ->count();

        $recentOriginGradeDetails = array_values(array_filter([
            $recentOrigins !== [] ? implode(', ', array_slice(array_values($recentOrigins), 0, 3)) : null,
            $recentGrades !== [] ? implode(', ', array_slice(array_values($recentGrades), 0, 3)) : null,
        ]));

        $marketInsights = [
            [
                'key' => 'new',
                'label' => 'Newly published offers',
                'value' => (string) $recentOffers->count(),
                'detail' => 'Added in the last 7 days',
            ],
            [
                'key' => 'prices',
                'label' => 'Recently updated prices',
                'value' => (string) count($recentlyChangedPriceMarketIds),
                'detail' => 'Recorded price changes in the last 7 days',
            ],
            [
                'key' => 'expiry',
                'label' => 'Approaching expiry',
                'value' => (string) count($approachingExpiryMarketIds),
                'detail' => 'Offers expiring within 7 days',
            ],
            [
                'key' => 'matching',
                'label' => 'Matches your sourcing needs',
                'value' => $hasBuyerPreferences ? (string) $matchingPreferenceMarketIds : '—',
                'detail' => $hasBuyerPreferences ? 'Based on your saved buyer preferences' : 'Add buyer preferences to see matches',
            ],
            [
                'key' => 'origins',
                'label' => 'New origins and grades',
                'value' => count($recentOrigins).' '.(count($recentOrigins) === 1 ? 'origin' : 'origins')
                    .' · '.count($recentGrades).' '.(count($recentGrades) === 1 ? 'grade' : 'grades'),
                'detail' => $recentOriginGradeDetails !== []
                    ? implode(' · ', $recentOriginGradeDetails)
                    : 'No new origin or grade records this week',
            ],
            [
                'key' => 'quantity',
                'label' => 'Sufficient available quantity',
                'value' => (string) $sufficientQuantityCount,
                'detail' => 'Meet the listing minimum order',
            ],
        ];

        return Inertia::render('Market/PendingOffersIndex', [
            'offers' => $offers,
            'recommendedOffers' => $recommendedOffers,
            'marketInsights' => $marketInsights,
            'stats' => [
                'count' => (int) ($totals->offer_count ?? 0),
                'arabica' => (int) ($totals->arabica_count ?? 0),
                'robusta' => (int) ($totals->robusta_count ?? 0),
                'origins' => (int) ($totals->origin_count ?? 0),
                'available' => (int) ($totals->offer_count ?? 0),
            ],
        ]);
    }

    public function mine(Request $request): Response
    {
        return $this->indexView($request, 'mine');
    }

    public function enquiries(Request $request): Response
    {
        return $this->indexView($request, 'enquiries');
    }

    private function indexView(Request $request, string $view): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:100'],
            'origin' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'process' => ['nullable', 'string', 'max:100'],
            'seller' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_quantity' => ['nullable', 'numeric', 'min:0'],
            'max_quantity' => ['nullable', 'numeric', 'min:0'],
            'quality_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'max:40'],
            'market_id' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'in:recent,price_asc,price_desc,quantity_desc'],
        ]);

        $query = $this->availableOffersQuery()
            ->with(['lot', 'lot.sensoryProfile', 'user']);

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('title', 'like', $search)
                    ->orWhere('metadata->origin', 'like', $search)
                    ->orWhere('metadata->type', 'like', $search)
                    ->orWhereHas('lot', fn (Builder $lot): Builder => $lot
                        ->where('lot_number', 'like', $search)
                        ->orWhere('lot_name', 'like', $search)
                        ->orWhere('grade', 'like', $search))
                    ->orWhereHas('user', fn (Builder $user): Builder => $user
                        ->where('first_name', 'like', $search)
                        ->orWhere('last_name', 'like', $search));
            });
        }

        foreach (['type' => 'metadata->type', 'origin' => 'metadata->origin', 'process' => 'metadata->process'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->where($column, 'like', '%'.$filters[$filter].'%');
            }
        }
        if (! empty($filters['region'])) {
            $query->whereHas('lot', fn (Builder $lot): Builder => $lot->where('region', 'like', '%'.$filters['region'].'%'));
        }

        if (! empty($filters['grade'])) {
            $query->whereHas('lot', fn (Builder $lot): Builder => $lot->where('grade', 'like', '%'.$filters['grade'].'%'));
        }
        if (! empty($filters['seller'])) {
            $query->whereHas('user', fn (Builder $user): Builder => $user
                ->where('first_name', 'like', '%'.$filters['seller'].'%')
                ->orWhere('last_name', 'like', '%'.$filters['seller'].'%'));
        }
        if (isset($filters['min_price'])) {
            $query->where('price_per_unit', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('price_per_unit', '<=', $filters['max_price']);
        }
        if (isset($filters['quality_min'])) {
            // Quality is recorded against the physical lot. Ignore offers without a recorded score.
            $query->whereHas('lot', fn (Builder $lot): Builder => $lot->where('quality_score', '>=', $filters['quality_min']));
        }

        $availableQuantitySql = 'COALESCE(markets.available_quantity, markets.quantity - COALESCE(markets.reserved_quantity, 0))';
        if (isset($filters['min_quantity'])) {
            $query->whereRaw($availableQuantitySql.' >= ?', [$filters['min_quantity']]);
        }
        if (isset($filters['max_quantity'])) {
            $query->whereRaw($availableQuantitySql.' <= ?', [$filters['max_quantity']]);
        }

        match ($filters['sort'] ?? 'recent') {
            'price_asc' => $query->orderByRaw('markets.price_per_unit IS NULL')->orderBy('markets.price_per_unit')->orderByDesc('markets.id'),
            'price_desc' => $query->orderByDesc('markets.price_per_unit')->orderByDesc('markets.id'),
            'quantity_desc' => $query->orderByRaw($availableQuantitySql.' DESC')->orderByDesc('markets.id'),
            default => $query->latest('markets.created_at')->latest('markets.id'),
        };

        $offers = $query->paginate(12)->withQueryString();
        $offers->through(fn (Market $market): array => $this->shapeOffer($market));

        $myOffersQuery = Market::query()
            ->where('markets.user_id', $request->user()->id)
            ->whereNotNull('markets.lot_id')
            ->whereHas('lot', fn (Builder $lot): Builder => $lot->whereColumn('lots.user_id', 'markets.user_id'))
            ->with(['lot', 'user'])
            ->withCount(['lotRequests as open_enquiries_count' => fn (Builder $requests): Builder => $requests
                ->whereIn('status', ['published', 'pending', 'negotiating', 'agreement_preparation', 'pending_signatures', 'pending_due_diligence', 'awaiting_information'])]);

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $myOffersQuery->where(fn (Builder $builder): Builder => $builder
                ->where('markets.title', 'like', $search)
                ->orWhereHas('lot', fn (Builder $lot): Builder => $lot->where('lot_number', 'like', $search)
                    ->orWhere('lot_name', 'like', $search)->orWhere('grade', 'like', $search)));
        }
        if (! empty($filters['status'])) {
            if (in_array($filters['status'], ['published', 'live'], true)) {
                $myOffersQuery->whereIn('markets.id', (clone $this->availableOffersQuery())->select('markets.id'));
            } elseif ($filters['status'] === 'expired') {
                $myOffersQuery->where('markets.status', 'live')
                    ->whereDate('markets.metadata->offer_expires_at', '<', now()->toDateString());
            } elseif ($filters['status'] === 'unavailable') {
                $myOffersQuery->whereNotIn('markets.id', (clone $this->availableOffersQuery())->select('markets.id'));
            } else {
                $myOffersQuery->where('markets.status', $filters['status']);
            }
        }
        $myOffers = $myOffersQuery->latest('markets.created_at')->latest('markets.id')
            ->paginate(12, ['*'], 'mine_page')->withQueryString();
        $myOffers->through(fn (Market $market): array => [
            ...$this->shapeOffer($market),
            'open_enquiries_count' => (int) $market->open_enquiries_count,
            'can_withdraw' => $market->status === 'live',
        ]);

        $enquiries = $this->buyerRequests->offerRequests($request->user(), [
            'search' => $filters['search'] ?? null,
            'status' => $filters['status'] ?? null,
            'market_id' => $filters['market_id'] ?? null,
        ]);
        $enquiries->through(fn (LotRequest $lotRequest): array => $this->shapeEnquiry($lotRequest, (int) $request->user()->id));

        $workspaceCounts = $this->buyerRequests->offerWorkspaceCounts($request->user());
        $activeOffers = (clone $this->availableOffersQuery())->count();
        $myOffersCount = Market::query()->where('user_id', $request->user()->id)->whereNotNull('lot_id')
            ->whereHas('lot', fn (Builder $lot): Builder => $lot->whereColumn('lots.user_id', 'markets.user_id'))->count();

        return Inertia::render('Market/OffersIndex', [
            'offers' => $offers,
            'myOffers' => $myOffers,
            'enquiries' => $enquiries,
            'view' => $view,
            'stats' => [
                'active_offers' => $activeOffers,
                'my_offers' => $myOffersCount,
                ...$workspaceCounts,
            ],
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Market $market): Response
    {
        $market->load(['lot.sensoryProfile', 'lot.storageProfile', 'lot.images', 'user']);
        $isSeller = (int) $market->user_id === (int) $request->user()->id;
        $isAvailable = $this->isAvailableOffer($market);
        abort_unless($isAvailable || $isSeller, 404);

        $lot = $market->lot;
        abort_unless($lot, 404);

        $offerIds = Offer::query()->where('market_id', $market->id)->select('id');
        $proposalQuery = OfferProposal::query()
            ->where('market_id', $market->id)
            ->whereIn('offer_id', $offerIds);
        $viewerId = (int) $request->user()->id;
        $proposalHistory = $proposalQuery->with('buyer:id,first_name,last_name')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get()
            ->map(fn (OfferProposal $proposal): array => [
                'id' => $proposal->id,
                'reference' => $proposal->proposal_number,
                'participant' => (int) $proposal->buyer_user_id === $viewerId
                    ? 'Your proposal · '.$proposal->buyer?->name
                    : 'Buyer proposal',
                'quantity' => (float) $proposal->quantity,
                'unit' => $proposal->unit,
                'price' => (float) $proposal->proposed_price,
                'currency' => $proposal->currency,
                'destination' => $proposal->destination,
                'incoterm' => $proposal->incoterm,
                'preferred_delivery_date' => $proposal->preferred_delivery_date?->format('d M Y'),
                'status' => $proposal->status,
                'submitted_at' => $proposal->submitted_at?->format('d M Y, H:i'),
                'notes' => $proposal->notes,
            ])->values();

        return Inertia::render('Market/OfferDetail', [
            'offer' => [
                ...$this->shapeOffer($market),
                'proposal_history' => $proposalHistory,
                'description' => $market->description,
                'commercial_notes' => data_get($market->metadata, 'commercial_notes'),
                'offer_expires_at' => data_get($market->metadata, 'offer_expires_at'),
                'terms_history' => collect(data_get($market->metadata, 'commercial_terms_history', []))
                    ->map(fn (array $entry): array => [
                        'changed_at' => $entry['changed_at'] ?? null,
                        'terms' => $entry['terms'] ?? [],
                    ])->values(),
                'delivery_terms' => $market->delivery_terms,
                'payment_terms' => $market->payment_terms,
                'available_from' => $market->available_from,
                'delivery_method' => $market->delivery_method,
                'incoterm' => $market->incoterm,
                'quality' => [
                    'moisture' => $lot->moisture,
                    'defects_percentage' => $lot->defects_percentage,
                    'screen' => $lot->screen,
                    'cup_score' => $lot->quality_score,
                    'sensory' => $lot->sensoryProfile ? [
                        'aroma_score' => $lot->sensoryProfile->aroma_score,
                        'acidity_score' => $lot->sensoryProfile->acidity_score,
                        'body_score' => $lot->sensoryProfile->body_score,
                        'aftertaste_score' => $lot->sensoryProfile->aftertaste_score,
                        'flavor_notes' => $lot->sensoryProfile->flavor_notes,
                        'fragrance_notes' => $lot->sensoryProfile->fragrance_notes,
                        'cupping_notes' => $lot->sensoryProfile->cupping_notes,
                    ] : null,
                ],
                'image' => $market->image,
                'can_enquire' => $isAvailable && ! $isSeller,
                'can_withdraw' => $isSeller && $market->status === 'live',
                'is_seller' => $isSeller,
            ],
            'cropTypes' => CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
        ]);
    }

    public function withdraw(Request $request, Market $market)
    {
        DB::transaction(function () use ($request, $market): void {
            $locked = Market::query()->lockForUpdate()->findOrFail($market->id);
            Gate::authorize('update', $locked);
            abort_unless($locked->status === 'live', 409, 'Only a live offer can be withdrawn.');
            $locked->update(['status' => 'withdrawn']);

            LotRequest::query()
                ->where('market_id', $locked->id)
                ->whereIn('status', ['published', 'pending', 'negotiating', 'agreement_preparation', 'pending_signatures'])
                ->orderBy('id')
                ->get()
                ->each(fn (LotRequest $lotRequest) => $this->requestActivity->record(
                    $lotRequest,
                    $request->user(),
                    'offer_withdrawn',
                    'The seller withdrew the offer. This purchase request and its negotiation history remain available to the participants.',
                    $lotRequest->status,
                    $lotRequest->status,
                    data: ['market_id' => $locked->id],
                    eventKey: 'offer-withdrawn-'.$locked->id.'-request-'.$lotRequest->id,
                ));
        });

        return redirect()->route('market-offers.show', $market)->with('success', 'Offer withdrawn. Its lot and transaction history have been preserved.');
    }

    private function availableOffersQuery(): Builder
    {
        $availableQuantitySql = 'COALESCE(markets.available_quantity, markets.quantity - COALESCE(markets.reserved_quantity, 0))';

        return Market::query()
            ->where('markets.status', 'live')
            ->where('markets.is_public', true)
            ->whereNotNull('markets.lot_id')
            ->whereHas('lot', fn (Builder $lot): Builder => $lot
                ->whereColumn('lots.user_id', 'markets.user_id')
                ->marketEligible())
            ->whereRaw($availableQuantitySql.' > 0')
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('markets.minimum_order_quantity')
                ->orWhereRaw('markets.minimum_order_quantity <= '.$availableQuantitySql))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('markets.metadata->offer_expires_at')
                ->orWhereDate('markets.metadata->offer_expires_at', '>=', now()->toDateString()));
    }

    private function isAvailableOffer(Market $market): bool
    {
        if ($market->status !== 'live' || ! $market->is_public || ! $market->lot || ! $market->lot->isMarketEligible()
            || (int) $market->lot->user_id !== (int) $market->user_id
            || $this->markets->availableListingQuantity($market) <= 0
            || ($market->minimum_order_quantity !== null
                && (float) $market->minimum_order_quantity > $this->markets->availableListingQuantity($market))) {
            return false;
        }

        $expiresAt = data_get($market->metadata, 'offer_expires_at');

        return ! $expiresAt || $expiresAt >= now()->toDateString();
    }

    /** @return array<string, mixed> */
    private function shapeOffer(Market $market): array
    {
        $lot = $market->lot;

        return [
            'id' => $market->id,
            'reference' => $lot?->lot_number ?: 'Offer #'.$market->id,
            'title' => $market->title ?: $lot?->lot_name ?: $lot?->variety ?: 'Coffee lot',
            'type' => data_get($market->metadata, 'type') ?: $lot?->variety,
            'grade' => $lot?->grade,
            'origin' => data_get($market->metadata, 'origin') ?: $lot?->origin,
            'region' => $lot?->region,
            'process' => data_get($market->metadata, 'process') ?: $lot?->process,
            'crop_year' => $lot?->year_of_harvest,
            'lot_id' => $lot?->id,
            'lot_reference' => $lot?->lot_number,
            'quantity' => (float) $market->quantity,
            'available_quantity' => $this->markets->availableListingQuantity($market),
            'unit' => $market->unit ?: 'kg',
            'price' => $market->price_per_unit !== null ? (float) $market->price_per_unit : null,
            'currency' => $market->currency,
            'pricing_type' => $market->pricing_type,
            'minimum_order_quantity' => (float) ($market->minimum_order_quantity ?? 0),
            'packaging' => $lot?->packaging_type,
            'delivery_location' => $market->delivery_location,
            'incoterm' => $market->incoterm,
            'payment_terms' => $market->payment_terms,
            'available_from' => $market->available_from,
            'seller' => $market->user?->name ?: 'Listing seller',
            'quality_score' => $lot?->quality_score,
            'published_at' => $market->created_at?->toIso8601String(),
            'offer_expires_at' => data_get($market->metadata, 'offer_expires_at'),
            'status' => $this->offerStatus($market),
        ];
    }

    private function offerStatus(Market $market): string
    {
        $expiry = data_get($market->metadata, 'offer_expires_at');
        if ($expiry && $expiry < now()->toDateString()) {
            return 'expired';
        }
        if ($market->status !== 'live') {
            return $market->status;
        }

        return $this->isAvailableOffer($market) ? 'published' : 'unavailable';
    }

    /** @return array<string, mixed> */
    private function shapeEnquiry(LotRequest $request, int $participantId): array
    {
        $buyerId = (int) ($request->user_id ?? $request->created_by_user_id);
        $market = $request->market;
        $isBuyer = $buyerId === $participantId;
        $quote = $request->latestQuote;
        $agreement = $request->currentPurchaseAgreement;
        $lastActivity = $request->latestActivity;

        if (in_array($request->status, ['closed', 'rejected', 'cancelled'], true)) {
            $awaitingAction = 'View history';
        } elseif ($agreement?->status === 'fully_signed') {
            $awaitingAction = 'Review signed agreement';
        } elseif ($agreement && in_array($agreement->status, ['awaiting_buyer_signature', 'awaiting_seller_signature'], true)) {
            $awaitingAction = $agreement->status === ($isBuyer ? 'awaiting_buyer_signature' : 'awaiting_seller_signature')
                ? 'Sign agreement' : 'Waiting for other party';
        } elseif (! $quote) {
            $awaitingAction = $isBuyer ? 'Waiting for seller quotation' : 'Review enquiry';
        } elseif ($isBuyer && in_array($quote->status, ['submitted', 'revised'], true)) {
            $awaitingAction = 'Review quotation';
        } elseif (! $isBuyer && in_array($quote->status, ['submitted', 'revised'], true)) {
            $awaitingAction = 'Waiting for buyer response';
        } elseif ($isBuyer && $quote->status === 'changes_requested') {
            $awaitingAction = 'Waiting for seller revision';
        } elseif (! $isBuyer && $quote->status === 'changes_requested') {
            $awaitingAction = 'Revise quotation';
        } elseif (in_array($quote->status, ['terms_agreed', 'approved'], true)) {
            $awaitingAction = 'Review agreement';
        } elseif ($quote->status === 'rejected') {
            $awaitingAction = 'Review outcome';
        } else {
            $awaitingAction = 'Continue negotiation';
        }

        $counterparty = $isBuyer ? $market?->user : ($request->user ?? $request->createdBy);

        return [
            'id' => $request->id,
            'reference' => $request->request_number,
            'offer_id' => $market?->id,
            'offer_reference' => $market?->lot?->lot_number ?: 'Offer #'.($market?->id ?? '—'),
            'coffee' => $market?->title ?: $market?->lot?->lot_name ?: $request->crop_type ?: 'Coffee lot',
            'coffee_type' => $request->crop_type,
            'participant' => $counterparty?->name ?: 'Trading participant',
            'quantity' => (float) $request->quantity,
            'unit' => $request->unit,
            'proposed_price' => $quote?->unit_price !== null ? (float) $quote->unit_price : ($request->target_price !== null ? (float) $request->target_price : null),
            'currency' => $quote?->currency ?: $request->currency,
            'status' => $request->status,
            'quote_status' => $quote?->status,
            'agreement_status' => $agreement?->status,
            'last_activity_at' => ($lastActivity?->created_at ?: $request->updated_at)?->toIso8601String(),
            'last_activity' => $lastActivity?->message,
            'awaiting_action' => $awaitingAction,
            'is_buyer' => $isBuyer,
        ];
    }
}
