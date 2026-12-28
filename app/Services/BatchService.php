<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BatchFarmCollection;
use App\Models\FarmCollection;
use App\Models\LotBatch;
use App\Support\WeightMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BatchService
{
    /**
     * Look up a batch by its batch_number, returning its full details
     * (or null if no batch has that number).
     */
    public function findByNumber(string $batchNumber): ?Batch
    {
        return Batch::query()->where('batch_number', $batchNumber)->first();
    }

    /**
     * Paginate batches, optionally filtered by a free-text search term and
     * always scoped to their creator — the batch directory shows a user
     * their own batches, not every user's.
     */
    public function paginate(string $search, ?int $userId, int $perPage = 10, ?string $status = null): LengthAwarePaginator
    {
        return $this->search($search, $userId, $status)
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Build a batch query filtered by a free-text search term, scoped to
     * the given creator's own batches.
     *
     * Matches against batch number, warehouse location, notes, price,
     * quantity, weight, and the associated season's name.
     */
    public function search(string $term, ?int $userId, ?string $status = null): Builder
    {
        $term = trim($term);

        return Batch::query()
            ->when($userId !== null, fn (Builder $query) => $query->where('user_id', $userId))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->withSum('lotBatches', 'allocation_kg')
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->where('batch_number', 'like', "%{$term}%")
                        ->orWhere('warehouse_location', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%")
                        ->orWhere('price', 'like', "%{$term}%")
                        ->orWhere('quantity', 'like', "%{$term}%")
                        ->orWhere('weight', 'like', "%{$term}%");
                });
            });
    }

    /**
     * Aggregate batch stats for the directory page, scoped to the given
     * creator's own batches.
     *
     * @return array<string, int|float>
     */
    public function stats(?int $userId): array
    {
        $query = Batch::query()->when($userId !== null, fn (Builder $query) => $query->where('user_id', $userId));

        return [
            'total_batches' => (clone $query)->count(),
            'received_batches' => (clone $query)->where('status', 'received')->count(),
            'processing_batches' => (clone $query)->where('status', 'processing')->count(),
            'pending_batches' => (clone $query)->where('status', 'pending')->count(),
            'assigned_batches' => (clone $query)->where('status', Batch::STATUS_ASSIGNED_TO_LOT)->count(),
            'total_weight' => (float) (clone $query)->sum('weight'),
        ];
    }

    /**
     * Load the relations required to render a batch profile.
     */
    public function loadProfileRelations(Batch $batch): Batch
    {
        return $batch->load(['lotBatches.lot', 'user', 'batchFarmCollections.farmCollection.farm', 'batchStorage']);
    }

    /**
     * Pending, unassigned collections that can be added to a new batch or
     * to the supplied batch. Inventory-backed batches are scoped to that
     * inventory. New legacy batches remain scoped to the creator, while a
     * legacy batch preserves the existing authorized attach-by-code scope.
     *
     * @return EloquentCollection<int, FarmCollection>
     */
    public function availableFarmCollections(int $userId, ?int $inventoryId = null, ?Batch $batch = null): EloquentCollection
    {
        $query = FarmCollection::query()
            ->whereIn('status', ['pending', 'processing'])
            ->whereRaw('quantity > COALESCE((SELECT SUM(COALESCE(batch_farm_collection.input_quantity, farm_collections.quantity)) FROM batch_farm_collection WHERE batch_farm_collection.farm_collection_id = farm_collections.id), 0)')
            ->with('batchFarmCollections')
            ->with('farm')
            ->orderBy('collection_code');

        if ($batch) {
            if ($batch->inventory_id !== null) {
                $query->where('inventory_id', $batch->inventory_id);
            }
        } elseif ($inventoryId !== null) {
            $query->where('inventory_id', $inventoryId);
        } else {
            $query->whereNull('inventory_id')->where('user_id', $userId);
        }

        $collections = $query->get();
        $collections->each(function (FarmCollection $collection): void {
            $allocated = (float) $collection->batchFarmCollections->sum(fn (BatchFarmCollection $link): float => $link->input_quantity === null ? (float) $collection->quantity : (float) $link->input_quantity);
            $collection->setAttribute('allocated_quantity', $allocated);
            $collection->setAttribute('available_quantity', max((float) $collection->quantity - $allocated, 0));
        });

        return $collections;
    }

    /**
     * Return batches with remaining unallocated weight for a lot in this inventory.
     *
     * @return EloquentCollection<int, Batch>
     */
    public function availableForLot(int $userId, ?int $inventoryId): EloquentCollection
    {
        $query = Batch::query()
            ->eligibleForLot()
            ->whereRaw('COALESCE(weight, 0) > COALESCE((SELECT SUM(lot_batch.allocation_kg) FROM lot_batch WHERE lot_batch.batch_id = batches.id), 0)')
            ->withSum('lotBatches', 'allocation_kg')
            ->orderBy('batch_number');

        if ($inventoryId !== null) {
            $query->where('inventory_id', $inventoryId);
        } else {
            $query->whereNull('inventory_id')->where('user_id', $userId);
        }

        return $query->get();
    }

    /**
     * Create a batch from validated payload data.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $userId, ?int $inventoryId = null): Batch
    {
        return DB::transaction(function () use ($validated, $userId, $inventoryId): Batch {
            $allocationPayloads = $this->allocationPayloads($validated);
            $collectionIds = collect($allocationPayloads)->pluck('farm_collection_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            if ($collectionIds === []) {
                throw ValidationException::withMessages([
                    'collection_allocations' => 'Select at least one collection and enter its processing quantity.',
                ]);
            }

            $collections = $this->lockAndValidateCollections($collectionIds, $userId, $inventoryId);
            $allocations = $this->validateAllocations($allocationPayloads, $collections);
            $this->validateYield($allocations, (float) $validated['net_weight_kg'], $validated['yield_adjustment_reason'] ?? null);

            $batch = Batch::query()->create([
                'user_id' => $userId,
                'inventory_id' => $inventoryId,
                'batch_number' => $this->generateBatchNumber(),
                'variety' => $validated['variety'] ?? null,
                'warehouse_location' => $validated['warehouse_location'],
                'quantity' => $validated['quantity_bags'],
                'weight' => $validated['net_weight_kg'],
                'price' => $validated['price'] ?? null,
                'currency' => $validated['currency'] ?? 'USD',
                'moisture_content' => $validated['moisture_content'] ?? null,
                'processing_date' => $validated['processing_date'] ?? null,
                'processing_method' => $validated['processing_method'] ?? null,
                'drying_method' => $validated['drying_method'] ?? null,
                'drying_duration' => $validated['drying_duration'] ?? null,
                'milling_status' => $validated['milling_status'] ?? null,
                'screen_size' => $validated['screen_size'] ?? null,
                'defect_count' => $validated['defect_count'] ?? null,
                'cup_score' => $validated['cup_score'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'yield_adjustment_reason' => $validated['yield_adjustment_reason'] ?? null,
                'status' => 'received',
            ]);

            $this->attachLockedCollections($batch, $collections, $userId, $allocations);

            return $batch;
        });
    }

    /**
     * Generate a unique, human-readable batch number (e.g. BATCH-2026-AB12CD)
     * — used when the caller doesn't supply one on creation.
     */
    protected function generateBatchNumber(): string
    {
        do {
            $number = sprintf('BATCH-%d-%s', now()->year, strtoupper(Str::random(6)));
        } while (Batch::query()->where('batch_number', $number)->exists());

        return $number;
    }

    /**
     * Update a batch from validated payload data.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Batch $batch, array $validated): Batch
    {
        return DB::transaction(function () use ($batch, $validated): Batch {
            $lockedBatch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $hasLotLinks = $lockedBatch->lotBatches()->exists();
            $newWeight = $validated['net_weight_kg'];
            $allocatedKg = LotBatch::query()
                ->where('batch_id', $lockedBatch->id)
                ->lockForUpdate()
                ->sum('allocation_kg');

            $newWeightHundredths = WeightMath::toHundredths($validated['net_weight_kg']);
            $allocatedHundredths = WeightMath::toHundredths($allocatedKg);

            $collectionLinks = $lockedBatch->batchFarmCollections()->lockForUpdate()->get();
            $hasUnmeasuredInput = $collectionLinks->contains(fn (BatchFarmCollection $link): bool => $link->input_weight_kg === null);
            $measuredInputKg = (float) $collectionLinks->sum('input_weight_kg');
            if ($collectionLinks->isNotEmpty() && ! $hasUnmeasuredInput && (float) $newWeight > $measuredInputKg + 0.005 && trim((string) ($validated['yield_adjustment_reason'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'yield_adjustment_reason' => 'Explain why output exceeds the measured input weight.',
                ]);
            }

            if ($hasLotLinks && $newWeightHundredths < $allocatedHundredths) {
                throw ValidationException::withMessages([
                    'net_weight_kg' => sprintf('Batch weight (%s kg) cannot be less than its %s kg of recorded lot allocations.', WeightMath::fromHundredths($newWeightHundredths), WeightMath::fromHundredths($allocatedHundredths)),
                ]);
            }

            if ($hasLotLinks && $validated['batch_number'] !== $lockedBatch->batch_number) {
                throw ValidationException::withMessages([
                    'batch_number' => 'A batch number cannot be changed after it has been recorded in a lot traceability link.',
                ]);
            }

            $lockedBatch->update([
                'batch_number' => $validated['batch_number'],
                'variety' => $validated['variety'],
                'warehouse_location' => $validated['warehouse_location'],
                'quantity' => $validated['quantity_bags'],
                'weight' => $newWeight,
                'price' => $validated['price'],
                'currency' => $validated['currency'] ?? $lockedBatch->currency,
                'moisture_content' => $validated['moisture_content'] ?? null,
                'processing_date' => $validated['processing_date'],
                'processing_method' => $validated['processing_method'],
                'drying_method' => $validated['drying_method'],
                'drying_duration' => $validated['drying_duration'] ?? null,
                'milling_status' => $validated['milling_status'] ?? null,
                'screen_size' => $validated['screen_size'] ?? null,
                'defect_count' => $validated['defect_count'] ?? null,
                'cup_score' => $validated['cup_score'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'yield_adjustment_reason' => $validated['yield_adjustment_reason'] ?? $lockedBatch->yield_adjustment_reason,
            ]);

            return $lockedBatch->refresh();
        });
    }

    /**
     * Delete a batch.
     */
    public function destroy(Batch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $lockedBatch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($lockedBatch->lotBatches()->exists()) {
                throw ValidationException::withMessages([
                    'batch' => 'This batch has lot traceability links and cannot be deleted.',
                ]);
            }

            $lockedBatch->delete();
        });
    }

    /**
     * Delete a single batch by id.
     */
    public function destroyById(int $id): void
    {
        $this->destroy(Batch::query()->findOrFail($id));
    }

    /**
     * Link a farm collection to a batch, resolved by its collection_code,
     * via the batch_farm_collection pivot table. Records batch_id,
     * farm_collection_id, a denormalized copy of the collection's code,
     * the linking user, and a default "pending" status — every column the
     * pivot table has.
     */
    public function attachFarmCollection(Batch $batch, string $collectionCode, int $userId): BatchFarmCollection
    {
        $collection = FarmCollection::query()->where('collection_code', $collectionCode)->first();

        if (! $collection) {
            throw ValidationException::withMessages([
                'collection_code' => 'No farm collection with that code was found.',
            ]);
        }

        $links = $this->attachFarmCollections($batch, [$collection->id], $userId);

        return $links->first();
    }

    /**
     * Attach multiple pending collections as one atomic operation.
     *
     * @param  array<int, int|string>  $collectionIds
     * @return EloquentCollection<int, BatchFarmCollection>
     */
    public function attachFarmCollections(Batch $batch, array $collectionIds, int $userId, ?array $allocationPayloads = null, ?string $yieldAdjustmentReason = null): EloquentCollection
    {
        return DB::transaction(function () use ($batch, $collectionIds, $userId, $allocationPayloads, $yieldAdjustmentReason): EloquentCollection {
            if ($batch->lotBatches()->exists()) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => 'Collections cannot be added after this batch has been allocated to a lot.',
                ]);
            }

            $payloads = $allocationPayloads ?? collect($collectionIds)->map(fn ($id): array => ['farm_collection_id' => (int) $id, 'legacy_remaining' => true])->all();
            $ids = collect($payloads)->pluck('farm_collection_id')->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
                ->filter(fn ($id) => $id !== false && $id > 0)->unique()->sort()->values()->all();
            if ($ids === []) {
                throw ValidationException::withMessages([
                    'collection_allocations' => 'Select at least one collection allocation.',
                ]);
            }

            $collections = $this->lockAndValidateCollections($ids, $batch->user_id, $batch->inventory_id, $batch);

            $allocations = $this->validateAllocations($payloads, $collections);
            $existingLinks = $batch->batchFarmCollections()->get();
            $existingMeasuredInput = (float) $existingLinks->sum('input_weight_kg');
            if (! $existingLinks->contains(fn (BatchFarmCollection $link): bool => $link->input_weight_kg === null)) {
                $this->validateYield($allocations + ['existing_input_kg' => $existingMeasuredInput], (float) $batch->weight, $yieldAdjustmentReason ?? $batch->yield_adjustment_reason);
            }

            if ($yieldAdjustmentReason !== null && trim($yieldAdjustmentReason) !== '') {
                $batch->update(['yield_adjustment_reason' => $yieldAdjustmentReason]);
            }

            return $this->attachLockedCollections($batch, $collections, $userId, $allocations);
        });
    }

    /**
     * Lock source collection rows before checking status and existing links.
     * Every application attachment path uses this method, serializing
     * concurrent attempts to claim the same collection.
     *
     * @param  array<int, int>  $ids
     * @return EloquentCollection<int, FarmCollection>
     */
    private function lockAndValidateCollections(array $ids, int $ownerUserId, ?int $inventoryId, ?Batch $batch = null): EloquentCollection
    {
        if ($ids === []) {
            return new EloquentCollection();
        }

        $collections = FarmCollection::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($collections->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'farm_collection_ids' => 'One or more selected farm collections could not be found.',
            ]);
        }

        foreach ($collections as $collection) {
            if (! in_array($collection->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'collection_allocations' => "Collection {$collection->collection_code} is not available for processing.",
                ]);
            }

            $allocated = $this->allocatedCollectionQuantity($collection);
            if ((float) $collection->quantity - $allocated <= 0) {
                throw ValidationException::withMessages([
                    'collection_allocations' => "Collection {$collection->collection_code} has no remaining quantity.",
                ]);
            }

            $belongsToInventory = $inventoryId !== null
                ? (int) $collection->inventory_id === $inventoryId
                : ($batch !== null || ($collection->inventory_id === null && (int) $collection->user_id === $ownerUserId));

            if (! $belongsToInventory) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => "Collection {$collection->collection_code} is outside this inventory.",
                ]);
            }

            if ($batch !== null && $batch->inventory_id !== $inventoryId) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => 'A collection must belong to the same inventory as its batch.',
                ]);
            }
        }

        return $collections;
    }

    /**
     * @param  EloquentCollection<int, FarmCollection>  $collections
     * @return EloquentCollection<int, BatchFarmCollection>
     */
    private function attachLockedCollections(Batch $batch, EloquentCollection $collections, int $userId, array $allocations): EloquentCollection
    {
        $links = new EloquentCollection();

        foreach ($collections as $collection) {
            $allocation = $allocations[(int) $collection->id];
            $links->push(BatchFarmCollection::query()->create([
                'batch_id' => $batch->id,
                'farm_collection_id' => $collection->id,
                'farm_collection_code' => $collection->collection_code,
                'user_id' => $userId,
                'status' => 'processing',
                'input_quantity' => $allocation['input_quantity'],
                'input_unit' => $allocation['input_unit'],
                'input_weight_kg' => $allocation['input_weight_kg'],
                'allocation_date' => $allocation['allocation_date'] ?? now()->toDateString(),
                'metadata' => $allocation['metadata'] ?? null,
            ]));

            $collection->update(['status' => 'processing']);
        }

        return $links;
    }

    /** @param array<string, mixed> $validated @return array<int, array<string, mixed>> */
    private function allocationPayloads(array $validated): array
    {
        if (! empty($validated['collection_allocations'])) {
            return $validated['collection_allocations'];
        }

        // Backward compatibility for existing forms and API callers: an
        // ID-only request allocates the source's remaining recorded amount.
        return collect($this->normalizeCollectionIds($validated['farm_collection_ids'] ?? []))
            ->map(fn ($id): array => ['farm_collection_id' => (int) $id, 'legacy_remaining' => true])
            ->all();
    }

    /** @param array<int, array<string, mixed>> $payloads @param EloquentCollection<int, FarmCollection> $collections @return array<int, array<string, mixed>> */
    private function validateAllocations(array $payloads, EloquentCollection $collections): array
    {
        $byId = $collections->keyBy(fn (FarmCollection $collection): int => (int) $collection->id);
        $allocations = [];

        foreach ($payloads as $payload) {
            $id = (int) ($payload['farm_collection_id'] ?? 0);
            $collection = $byId->get($id);
            if (! $collection || isset($allocations[$id])) {
                throw ValidationException::withMessages(['collection_allocations' => 'Each selected collection must have one allocation entry.']);
            }

            $unit = strtolower(trim((string) ($payload['input_unit'] ?? $collection->unit ?? '')));
            if ($unit !== strtolower(trim((string) $collection->unit))) {
                throw ValidationException::withMessages(['collection_allocations' => "Allocation unit must match {$collection->collection_code}'s recorded unit ({$collection->unit})."]);
            }

            $alreadyAllocated = $this->allocatedCollectionQuantity($collection);
            $remaining = max((float) $collection->quantity - $alreadyAllocated, 0);
            $quantity = ! empty($payload['legacy_remaining']) ? $remaining : (float) ($payload['input_quantity'] ?? 0);
            if ($quantity <= 0 || $quantity > $remaining + 0.0005) {
                throw ValidationException::withMessages(['collection_allocations' => "{$collection->collection_code} has {$remaining} {$collection->unit} available for allocation."]);
            }

            $measuredWeight = $payload['input_weight_kg'] ?? null;
            $weightKg = match ($unit) {
                'kg', 'kilogram', 'kilograms' => $quantity,
                'lbs', 'lb', 'pound', 'pounds' => $quantity * 0.45359237,
                'mt', 'tonne', 'tonnes', 'metric tonne', 'metric tonnes' => $quantity * 1000,
                'bags' => is_numeric($measuredWeight) && (float) $measuredWeight > 0 ? (float) $measuredWeight : null,
                default => is_numeric($measuredWeight) && (float) $measuredWeight > 0 ? (float) $measuredWeight : null,
            };

            if ($weightKg === null && empty($payload['legacy_remaining'])) {
                throw ValidationException::withMessages(['collection_allocations' => "A measured input weight in kilograms is required for {$collection->collection_code}; its unit has no recorded conversion factor."]);
            }

            $allocations[$id] = [
                'input_quantity' => round($quantity, 3),
                'input_unit' => $collection->unit,
                'input_weight_kg' => $weightKg === null ? null : round($weightKg, 3),
                'allocation_date' => $payload['allocation_date'] ?? now()->toDateString(),
                'metadata' => $payload['metadata'] ?? null,
            ];
        }

        return $allocations;
    }

    /** @param array<int, array<string, mixed>> $allocations */
    private function validateYield(array $allocations, float $outputKg, ?string $reason): void
    {
        foreach ($allocations as $key => $allocation) {
            if (is_int($key) && ($allocation['input_weight_kg'] ?? null) === null) {
                return;
            }
        }

        $inputKg = array_sum(array_column($allocations, 'input_weight_kg')) + (float) ($allocations['existing_input_kg'] ?? 0);
        if ($outputKg > $inputKg + 0.005 && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['yield_adjustment_reason' => 'Explain why output exceeds the measured input weight.']);
        }
    }

    private function allocatedCollectionQuantity(FarmCollection $collection): float
    {
        return (float) $collection->batchFarmCollections()->get()->sum(
            fn (BatchFarmCollection $link): float => $link->input_quantity === null
                ? (float) $collection->quantity
                : (float) $link->input_quantity
        );
    }

    /** @param array<int, int|string> $ids @return array<int, int> */
    private function normalizeCollectionIds(array $ids): array
    {
        return collect($ids)
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false && $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
