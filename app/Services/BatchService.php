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
    public function paginate(string $search, int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->search($search, $userId)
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
    public function search(string $term, int $userId): Builder
    {
        $term = trim($term);

        return Batch::query()
            ->where('user_id', $userId)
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
    public function stats(int $userId): array
    {
        return [
            'total_batches' => Batch::query()->where('user_id', $userId)->count(),
            'received_batches' => Batch::query()->where('user_id', $userId)->where('status', 'received')->count(),
            'total_weight' => (float) Batch::query()->where('user_id', $userId)->sum('weight'),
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
            ->where('status', 'pending')
            ->whereDoesntHave('batchFarmCollections')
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

        return $query->get();
    }

    /**
     * Return unassigned batches that can be connected to a lot in this inventory.
     *
     * @return EloquentCollection<int, Batch>
     */
    public function availableForLot(int $userId, ?int $inventoryId): EloquentCollection
    {
        $query = Batch::query()
            ->eligibleForLot()
            ->whereDoesntHave('lotBatches')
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
            $collectionIds = $this->normalizeCollectionIds($validated['farm_collection_ids'] ?? []);
            if ($collectionIds === []) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => 'Select at least one pending farm collection before creating a batch.',
                ]);
            }

            $collections = $this->lockAndValidateCollections($collectionIds, $userId, $inventoryId);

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
                'status' => 'received',
            ]);

            $this->attachLockedCollections($batch, $collections, $userId);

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
    public function attachFarmCollections(Batch $batch, array $collectionIds, int $userId): EloquentCollection
    {
        return DB::transaction(function () use ($batch, $collectionIds, $userId): EloquentCollection {
            if ($batch->lotBatches()->exists()) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => 'Collections cannot be added after this batch has been allocated to a lot.',
                ]);
            }

            $ids = $this->normalizeCollectionIds($collectionIds);
            if ($ids === []) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => 'Select at least one pending farm collection.',
                ]);
            }

            $collections = $this->lockAndValidateCollections($ids, $batch->user_id, $batch->inventory_id, $batch);

            return $this->attachLockedCollections($batch, $collections, $userId);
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
            if ($collection->status !== 'pending') {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => "Collection {$collection->collection_code} is no longer pending.",
                ]);
            }

            if ($collection->batchFarmCollections()->exists()) {
                throw ValidationException::withMessages([
                    'farm_collection_ids' => "Collection {$collection->collection_code} is already assigned to a batch.",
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
    private function attachLockedCollections(Batch $batch, EloquentCollection $collections, int $userId): EloquentCollection
    {
        $links = new EloquentCollection();

        foreach ($collections as $collection) {
            $links->push(BatchFarmCollection::query()->create([
                'batch_id' => $batch->id,
                'farm_collection_id' => $collection->id,
                'farm_collection_code' => $collection->collection_code,
                'user_id' => $userId,
                'status' => 'processing',
            ]));

            $collection->update(['status' => 'processing']);
        }

        return $links;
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
