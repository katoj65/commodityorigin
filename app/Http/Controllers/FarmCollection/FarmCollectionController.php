<?php

namespace App\Http\Controllers\FarmCollection;

use App\Http\Controllers\Controller;
use App\Http\Resources\FarmCollectionActivityResource;
use App\Http\Resources\FarmCollectionResource;
use App\Http\Resources\FarmResource;
use App\Http\Resources\FarmSustainabilityPracticeResource;
use App\Http\Resources\UserFarmOwnershipResource;
use App\Http\Resources\WeatherForecastResource;
use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\FarmCollection;
use App\Models\Farm;
use App\Models\FarmCollectionActivity;
use App\Models\FarmCollectionActivityMetadata;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\SeasonMetadata;
use App\Models\SustainabilityPracticesMetadata;
use App\Models\UserFarmOwnership;
use App\Services\FarmCollectionActivityService;
use App\Services\FarmService;
use App\Services\FarmSustainabilityPracticeService;
use App\Services\WeatherForecastService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FarmCollectionController extends Controller
{
    public function __construct(
        private readonly FarmCollectionActivityService $activities,
        private readonly FarmSustainabilityPracticeService $sustainabilityPractices,
        private readonly FarmService $farms,
        private readonly WeatherForecastService $weather,
    ) {
    }

    /** Display all collections to administrators and the signed-in seller's records to sellers. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', FarmCollection::class);

        $user = $request->user();
        $farmCollections = FarmCollection::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->with(['farm.creator', 'farm.legacyUser', 'farm.farmer', 'batchFarmCollections.batch'])
            ->latest('collection_date')
            ->get();

        $inventoryUserId = $user->isAdmin() ? null : $user->id;
        $recordedCollectionKg = $farmCollections
            ->where('unit', 'kg')
            ->sum('quantity');

        $totalBatchKg = Batch::query()
            ->when($inventoryUserId !== null, fn ($query) => $query->where('user_id', $inventoryUserId))
            ->sum('weight');

        $availableLotKg = Lot::query()
            ->when($inventoryUserId !== null, fn ($query) => $query->where('user_id', $inventoryUserId))
            ->with('market')
            ->get()
            ->sum(fn (Lot $lot): float => max((float) ($lot->market?->available_quantity ?? $lot->net_weight_kg ?? 0), 0));

        $inventoryAvailability = [
            ['label' => 'Farm collections', 'quantity_kg' => round((float) $recordedCollectionKg, 2), 'quantity_label' => 'Collected', 'icon' => 'bi-collection', 'route' => 'farm-collection.index'],
            ['label' => 'Batches', 'quantity_kg' => round((float) $totalBatchKg, 2), 'quantity_label' => 'Total weight', 'icon' => 'bi-box-seam', 'route' => 'batch.index'],
            ['label' => 'Lots', 'quantity_kg' => round((float) $availableLotKg, 2), 'quantity_label' => 'Available', 'icon' => 'bi-boxes', 'route' => 'lot.index'],
        ];

        $farms = $user->isAdmin()
            ? $this->farms->list()
            : \App\Models\Farm::query()
                ->where(function ($query) use ($user): void {
                    $query->where('created_by_user_id', $user->id)
                        ->orWhere('user_id', $user->id)
                        ->orWhereHas('owners', fn ($owners) => $owners->where('user_id', $user->id));
                })
                ->with(['creator', 'legacyUser', 'farmer'])
                ->latest()
                ->get();
        $collectionCount = $farmCollections->count();
        $batchedCollectionCount = $farmCollections
            ->filter(fn (FarmCollection $collection): bool => $collection->batchFarmCollections->isNotEmpty())
            ->count();
        $kpiCards = [
            ['icon' => 'receipt', 'label' => 'Collections', 'value' => (string) $collectionCount, 'note' => 'Recorded farm intake events'],
            [
                'icon' => 'distribute-vertical',
                'label' => 'Coffee Collected',
                'value' => number_format((float) $farmCollections->where('unit', 'kg')->sum('quantity'), 2),
                'unit' => 'kg',
                'note' => 'Kilogram records only',
            ],
            ['icon' => 'cash-coin', 'label' => 'Pending Payment', 'value' => (string) $farmCollections->where('payment_status', 'pending')->count(), 'note' => 'Collection records awaiting payment'],
            ['icon' => 'arrow-left-right', 'label' => 'Linked to Batches', 'value' => (string) $batchedCollectionCount, 'note' => 'Collections with a batch link'],
            ['icon' => 'box-seam', 'label' => 'Awaiting Batching', 'value' => (string) ($collectionCount - $batchedCollectionCount), 'note' => 'Collections without a batch link'],
        ];

        /* Weather is regional, not per-farm, and this page isn't scoped
           to one farm — so the outlook shown is for the most recently
           added farm's district, the same matchRegionFor()
           lookup FarmController::show() uses for a single farm. */
        $weatherRegion = $farms->isNotEmpty() ? $this->weather->matchRegionFor($farms->first()->district) : null;
        $weatherOutlook = $weatherRegion ? $this->weather->monthlyOutlookForRegion($weatherRegion) : collect();

        return Inertia::render('FarmCollection/FarmCollectionIndex', [
            'coffeeTypeOptions' => CropVarietyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'harvestSeasonOptions' => SeasonMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'seasons' => SeasonMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'description']),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'farms' => FarmResource::collection($farms)->resolve(),
            'weatherRegion' => $weatherRegion,
            'weatherOutlook' => WeatherForecastResource::collection($weatherOutlook)->resolve(),
            'farmCollections' => FarmCollectionResource::collection($farmCollections)->resolve(),
            'kpiCards' => $kpiCards,
            'inventoryAvailability' => $inventoryAvailability,
            'collectionImportResult' => session('collection_import_result'),
        ]);
    }

    /**
     * Display a single farm collection's details.
     */
    public function show(FarmCollection $collection): Response
    {
        Gate::authorize('view', $collection);

        $collection->load(['farm.certifications', 'farm.creator', 'farm.legacyUser', 'farm.farmer', 'user']);

        $farmOwner = $collection->farm_id
            ? UserFarmOwnership::query()
                ->where('farm_id', $collection->farm_id)
                ->with('user')
                ->orderByDesc('is_primary')
                ->orderByDesc('created_at')
                ->first()
            : null;

        $farmOwnerData = $farmOwner
            ? UserFarmOwnershipResource::make($farmOwner)->resolve()
            : null;

        return Inertia::render('FarmCollection/FarmCollectionProfile', [
            'collection' => FarmCollectionResource::make($collection)->resolve(),
            'custodyChain' => $this->custodyChain($collection),
            'farmOwner' => $farmOwnerData,
            'coffeeTypeOptions' => CropVarietyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'harvestSeasonOptions' => SeasonMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'activities' => FarmCollectionActivityResource::collection($this->activities->forCollection($collection))->resolve(),
            'activityOptions' => FarmCollectionActivityMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (FarmCollectionActivityMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'sustainabilityPractices' => FarmSustainabilityPracticeResource::collection(
                $collection->farm ? $this->sustainabilityPractices->forFarm($collection->farm) : []
            )->resolve(),
            'sustainabilityPracticeOptions' => SustainabilityPracticesMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (SustainabilityPracticesMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
        ]);
    }

    /** Display a collection through a farm-scoped timeline link. */
    public function showForFarm(Farm $farm, FarmCollection $collection): Response
    {
        abort_unless((int) $collection->farm_id === (int) $farm->id, 404);
        Gate::authorize('view', $collection);

        return $this->show($collection);
    }

    /**
     * Trace this collection forward through the real custody chain —
     * batch (via batch_farm_collection), lot (via lot_batch), and
     * blockchain commit — so the profile's lineage strip only shows
     * stages this specific collection has actually reached. A step
     * that hasn't happened yet is omitted rather than filled with a
     * placeholder code.
     */
    private function custodyChain(FarmCollection $collection): array
    {
        $links = BatchFarmCollection::query()
            ->where('farm_collection_id', $collection->id)
            ->with('batch.lotBatches.lot.blockchain')
            ->orderBy('id')
            ->get();
        $link = $links->first();
        $batch = $link?->batch;

        $lotLink = $batch
            ? LotBatch::query()->where('batch_id', $batch->id)->with('lot.blockchain')->first()
            : null;
        $lot = $lotLink?->lot;

        /* ── Only shown when it's a sane fraction of the batch (0-100%) —
           a batch's recorded weight doesn't always reconcile with the
           sum of its linked collections, and a ">100%" figure would
           read as broken rather than communicate anything real. ────── */
        $contributionPct = null;
        if ($batch && $link?->input_weight_kg !== null && (float) $batch->weight > 0) {
            $pct = round((float) $link->input_weight_kg / (float) $batch->weight * 100, 1);
            $contributionPct = ($pct > 0 && $pct <= 100) ? $pct : null;
        }

        return [
            'batches' => $links->map(fn (BatchFarmCollection $allocation): array => [
                'id' => $allocation->batch?->id,
                'batch_number' => $allocation->batch?->batch_number,
                'input_quantity' => $allocation->input_quantity,
                'input_unit' => $allocation->input_unit,
                'input_weight_kg' => $allocation->input_weight_kg,
                'allocation_date' => optional($allocation->allocation_date)?->toDateString(),
                'lots' => $allocation->batch?->lotBatches->map(fn (LotBatch $lotBatch): ?array => $lotBatch->lot ? [
                    'id' => $lotBatch->lot->id,
                    'lot_number' => $lotBatch->lot->lot_number,
                    'lot_name' => $lotBatch->lot->lot_name,
                    'allocation_kg' => $lotBatch->allocation_kg,
                ] : null)->filter()->values()->all() ?? [],
            ])->values()->all(),
            'batch' => $batch ? [
                'id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'weight' => (float) $batch->weight,
                'status' => $batch->status,
                'contribution_pct' => $contributionPct,
            ] : null,
            'lot' => $lot ? [
                'id' => $lot->id,
                'lot_number' => $lot->lot_number,
                'lot_name' => $lot->lot_name,
                'net_weight_kg' => $lot->net_weight_kg !== null ? (float) $lot->net_weight_kg : null,
                'grade' => $lot->grade,
                'status' => $lot->status,
            ] : null,
            'tokenised' => ($lot && $lot->blockchain) ? [
                'hash' => $lot->blockchain->hash,
                'network' => $lot->blockchain->network,
                'committed_at' => optional($lot->blockchain->committed_at)?->toDateTimeString(),
            ] : null,
        ];
    }

    /**
     * Record a manual activity-log entry for this farm collection —
     * `event` must be an active slug in farm_collection_activity_metadata.
     */
    public function storeActivity(Request $request, FarmCollection $collection): RedirectResponse
    {
        Gate::authorize('update', $collection);

        $validated = $request->validate([
            'event' => [
                'required',
                'string',
                Rule::exists('farm_collection_activity_metadata', 'slug')->where('is_active', true),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $this->activities->record($collection, $validated['event'], $validated['description'] ?? null, $request->user()->id);

        return back()->with('success', 'Activity recorded.');
    }

    /**
     * Remove one activity-log entry from this farm collection.
     */
    public function destroyActivity(FarmCollection $collection, FarmCollectionActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $collection);
        abort_unless((int) $activity->farm_collection_id === (int) $collection->id, 404);

        $this->activities->delete($activity);

        return back()->with('success', 'Activity removed.');
    }
}
