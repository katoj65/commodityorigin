<?php

namespace App\Http\Controllers\Batch;

use App\Http\Controllers\Controller;
use App\Http\Resources\BatchActivityResource;
use App\Http\Resources\BatchResource;
use App\Http\Resources\FarmCollectionResource;
use App\Models\Batch;
use App\Models\BatchActivity;
use App\Models\BatchActivityMetadata;
use App\Models\Currency;
use App\Models\CropVarietyMetadata;
use App\Models\DryingMethodMetadata;
use App\Models\MillingMetadata;
use App\Models\ProcessingMetadata;
use App\Services\BatchActivityService;
use App\Services\BatchService;
use App\Services\BatchStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    public function __construct(
        private readonly BatchService $batches,
        private readonly BatchActivityService $activities,
        private readonly BatchStorageService $batchStorage,
    ) {
    }

    /**
     * Look up a batch by its batch_number — used by the "Attach Batch"
     * modal on the lot profile page. Open to any authenticated user, same
     * as the farm/collection code lookups; the mutating action that links
     * it to a lot is what's policy-gated, not this lookup.
     */
    public function findByNumber(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'batch_number' => ['required', 'string', 'max:255'],
        ]);

        $batch = $this->batches->findByNumber($validated['batch_number']);

        if (! $batch) {
            return response()->json(['message' => 'No batch with that number was found.'], 404);
        }

        Gate::authorize('view', $batch);

        return response()->json(BatchResource::make($batch)->resolve());
    }

    /**
     * Display the batch directory — a user's own created batches, not
     * every user's. Open to any authenticated user (no role gate); the
     * scoping to `user_id` is what keeps this private per creator.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Batch::class);

        $search = trim((string) $request->string('search')->value());
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['pending', 'processing', 'received', Batch::STATUS_ASSIGNED_TO_LOT])],
        ]);
        $status = $validated['status'] ?? null;
        $user = $request->user();
        $userId = $user->isAdmin() ? null : $user->id;
        $inventory = $user->inventory;

        $paginator = $this->batches
            ->paginate($search, $userId, status: $status)
            ->through(fn (Batch $batch): array => [
                ...BatchResource::make($batch)->resolve(),
                'show_url' => route('batch.show', $batch),
            ]);

        return Inertia::render('Batch/BatchesPage', [
            'batches' => [
                'data' => array_values($paginator->items()),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
            ],
            'stats' => $this->batches->stats($userId),
            'processingMethods' => ProcessingMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'dryingMethodOptions' => DryingMethodMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'millingOptions' => MillingMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'varietyOptions' => CropVarietyMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'availableFarmCollections' => FarmCollectionResource::collection(
                $this->batches->availableFarmCollections(
                    $user->id,
                    $inventory?->isActive() ? $inventory->id : null,
                )
            )->resolve(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display the specified batch profile.
     */
    public function show(Request $request, Batch $batch): Response
    {
        Gate::authorize('view', $batch);
        $this->batches->loadProfileRelations($batch);

        return Inertia::render('Batch/BatchProfile', [
            'batch' => BatchResource::make($batch)->resolve(),
            'processingMethods' => ProcessingMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name'),
            'currencyOptions' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('code'),
            'activities' => BatchActivityResource::collection($this->activities->forBatch($batch))->resolve(),
            'activityOptions' => BatchActivityMetadata::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['slug', 'name'])
                ->map(fn (BatchActivityMetadata $option): array => [
                    'slug' => $option->slug,
                    'name' => $option->name,
                ]),
            'availableFarmCollections' => FarmCollectionResource::collection(
                $this->batches->availableFarmCollections(
                    $request->user()->id,
                    $batch->inventory_id,
                    $batch,
                )
            )->resolve(),
        ]);
    }

    /**
     * Store a newly created batch.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Batch::class);

        $validated = $this->validateBatchData($request);
        $inventory = $request->user()->inventory;
        $isInventoryEntry = $request->routeIs('inventory.batches.store');

        abort_if($isInventoryEntry && ! $inventory?->isActive(), 403, 'Activate your inventory before adding a batch.');

        $this->batches->create($validated, $request->user()->id, $inventory?->isActive() ? $inventory->id : null);

        if ($isInventoryEntry) {
            return redirect()
                ->route('inventory.index', ['tab' => 'batches'])
                ->with('success', 'Batch added to your inventory.');
        }

        return back()->with('success', 'Batch added successfully.');
    }

    /**
     * Update the specified batch.
     */
    public function update(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $validated = $this->validateBatchData($request, $batch);

        $this->batches->update($batch, $validated);

        return back()->with('success', 'Batch updated successfully.');
    }

    /**
     * Delete the specified batch.
     */
    public function destroy(Batch $batch): RedirectResponse
    {
        Gate::authorize('delete', $batch);

        $this->batches->destroy($batch);

        return redirect()
            ->route('batch.index')
            ->with('success', 'Batch deleted successfully.');
    }

    /**
     * Link a farm collection to this batch, found by its collection_code,
     * via the batch_farm_collection pivot table.
     */
    public function attachFarmCollection(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $validated = $request->validate([
            'farm_collection_ids' => ['sometimes', 'array', 'min:1', 'max:100'],
            'farm_collection_ids.*' => ['integer', 'exists:farm_collections,id'],
            'collection_allocations' => ['sometimes', 'array', 'min:1', 'max:100'],
            'collection_allocations.*.farm_collection_id' => ['required', 'integer', 'exists:farm_collections,id'],
            'collection_allocations.*.input_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'collection_allocations.*.input_unit' => ['required', 'string', 'max:20'],
            'collection_allocations.*.input_weight_kg' => ['nullable', 'numeric', 'gt:0', 'decimal:0,3'],
            'collection_allocations.*.allocation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'collection_allocations.*.metadata' => ['nullable', 'array'],
            'yield_adjustment_reason' => ['nullable', 'string', 'max:1000'],
            'collection_code' => ['required_without_all:farm_collection_ids,collection_allocations', 'string', 'max:255'],
        ]);

        if (isset($validated['collection_allocations'])) {
            $this->batches->attachFarmCollections($batch, [], $request->user()->id, $validated['collection_allocations'], $validated['yield_adjustment_reason'] ?? null);
        } elseif (isset($validated['farm_collection_ids'])) {
            $this->batches->attachFarmCollections($batch, $validated['farm_collection_ids'], $request->user()->id);
        } else {
            $this->batches->attachFarmCollection($batch, $validated['collection_code'], $request->user()->id);
        }

        return back()->with('success', 'Farm collection linked to this batch.');
    }

    /**
     * Record or update this batch's bonded-warehousing/storage detail.
     */
    public function storeStorage(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $validated = $request->validate([
            'location' => ['required', 'string', 'max:255'],
            'storage_bay' => ['required', 'string', 'max:255'],
            'date_stored' => ['required', 'date', 'before_or_equal:today'],
            'quantity_stored_kg' => ['required', 'numeric', 'min:0.01'],
            'climate_ambient' => ['nullable', 'string', 'max:255'],
            'physical_pallet' => ['nullable', 'string', 'max:255'],
            'packaging_spec' => ['nullable', 'string', 'max:255'],
        ]);

        $this->batchStorage->store($batch, $validated);

        return back()->with('success', 'Storage record saved.');
    }

    /**
     * Record a manual activity-log entry for this batch — `event` must be
     * an active slug in batch_activity_metadata.
     */
    public function storeActivity(Request $request, Batch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $validated = $request->validate([
            'event' => [
                'required',
                'string',
                Rule::exists('batch_activity_metadata', 'slug')->where('is_active', true),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $this->activities->record($batch, $validated['event'], $validated['description'] ?? null, $request->user()->id);

        return back()->with('success', 'Activity recorded.');
    }

    /**
     * Remove one activity-log entry from this batch.
     */
    public function destroyActivity(Batch $batch, BatchActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $batch);
        abort_unless((int) $activity->batch_id === (int) $batch->id, 404);

        $this->activities->delete($activity);

        return back()->with('success', 'Activity removed.');
    }

    /**
     * Validate batch create/update payloads.
     *
     * @return array<string, mixed>
     */
    private function validateBatchData(Request $request, ?Batch $batch = null): array
    {
        $rules = [
            'variety' => ['required', 'string', 'max:255'],
            'warehouse_location' => ['required', 'string', 'max:255'],
            'quantity_bags' => ['required', 'integer', 'min:1'],
            'net_weight_kg' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'moisture_content' => ['nullable', 'numeric', 'between:0,100'],
            'processing_date' => ['required', 'date', 'before_or_equal:today'],
            'processing_method' => ['required', 'string', 'max:255'],
            'drying_method' => ['required', 'string', 'max:255'],
            'drying_duration' => ['nullable', 'integer', 'min:0'],
            'milling_status' => ['nullable', 'string', 'max:255'],
            'screen_size' => ['nullable', 'string', 'max:255'],
            'defect_count' => ['nullable', 'integer', 'min:0'],
            'cup_score' => ['nullable', 'numeric', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'yield_adjustment_reason' => ['nullable', 'string', 'max:1000'],
        ];

        // batch_number is auto-generated on create and never accepted from
        // the client there; on update it's carried through read-only by the
        // edit form, so it's still validated to guard against tampering.
        if ($batch !== null) {
            $rules['batch_number'] = [
                'required',
                'string',
                'max:100',
                Rule::unique('batches', 'batch_number')->ignore($batch),
            ];
        } else {
            $rules['farm_collection_ids'] = ['required_without:collection_allocations', 'array', 'min:1', 'max:100'];
            $rules['farm_collection_ids.*'] = ['integer', 'exists:farm_collections,id'];
            $rules['collection_allocations'] = ['required_without:farm_collection_ids', 'array', 'min:1', 'max:100'];
            $rules['collection_allocations.*.farm_collection_id'] = ['required', 'integer', 'exists:farm_collections,id'];
            $rules['collection_allocations.*.input_quantity'] = ['required_without:farm_collection_ids', 'numeric', 'gt:0', 'decimal:0,3'];
            $rules['collection_allocations.*.input_unit'] = ['required_without:farm_collection_ids', 'string', 'max:20'];
            $rules['collection_allocations.*.input_weight_kg'] = ['nullable', 'numeric', 'gt:0', 'decimal:0,3'];
            $rules['collection_allocations.*.allocation_date'] = ['nullable', 'date', 'before_or_equal:today'];
            $rules['collection_allocations.*.metadata'] = ['nullable', 'array'];
        }

        return $request->validate($rules);
    }
}
