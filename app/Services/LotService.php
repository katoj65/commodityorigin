<?php

namespace App\Services;

use App\Helpers\ImageUploadHelper;
use App\Helpers\QrCodeHelper;
use App\Http\Resources\BlockchainResource;
use App\Models\Batch;
use App\Models\CropVarietyMetadata;
use App\Models\Farm;
use App\Models\AcidityMetadata;
use App\Models\AftertasteMetadata;
use App\Models\AromaMetadata;
use App\Models\BodyMetadata;
use App\Models\FlavorMetadata;
use App\Models\Lot;
use App\Models\LotBatch;
use App\Models\LotRequest;
use App\Models\Market;
use App\Models\ProcessingMetadata;
use App\Models\User;
use App\Models\UserFarmOwnership;
use App\Support\WeightMath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LotService
{
    public function __construct(
        private readonly BatchService $batches,
        private readonly BlockchainService $blockchain,
        private readonly MarketImageService $marketImages,
        private readonly LotBatchFarmCollectionService $lotBatchFarmCollections,
    ) {
    }

    /**
     * Get a base query builder for lots.
     */
    public function query(): Builder
    {
        return Lot::query();
    }

    /**
     * Create a lot and optionally connect multiple eligible batches in one
     * transaction. Every lot gets its traceability QR code and ledger commit.
     * `flavor_ids`, if present, is synced onto the lot's flavor-notes
     * many-to-many relation rather than mass-assigned as a plain column.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $image, int $userId, ?int $inventoryId = null): Lot
    {
        $flavorIds = $data['flavor_ids'] ?? null;
        $batchIds = $data['batch_ids'] ?? [];
        unset($data['flavor_ids']);
        unset($data['batch_ids']);

        return DB::transaction(function () use ($data, $image, $userId, $inventoryId, $flavorIds, $batchIds): Lot {
            $batches = $this->lockAndValidateAssignableBatches($batchIds, $userId, $inventoryId, $userId);
            $netWeightHundredths = (int) $data['quantity_bags'] * WeightMath::toHundredths($data['bag_weight_kg']);
            $netWeight = WeightMath::fromHundredths($netWeightHundredths);
            $this->assertAllocationsFitLot($batches, $netWeightHundredths);

            $lot = Lot::query()->create([
                ...$data,
                'lot_number' => $this->generateLotNumber(),
                'image' => ImageUploadHelper::store($image, 'lots'),
                'net_weight_kg' => $netWeight,
                'user_id' => $userId,
                'inventory_id' => $inventoryId,
                'status' => 'draft',
            ]);

            if ($flavorIds !== null) {
                $lot->flavors()->sync($flavorIds);
            }

            if ($batches->isNotEmpty()) {
                $this->persistBatchAssignments($lot, $batches, $userId, $netWeight);
            }

            $this->blockchain->commitLot($lot, $userId);

            return $this->ensureQrCode($lot);
        });
    }

    /**
     * Ensure a lot has a traceability QR code, generating and persisting
     * one when it is missing. Lots created before QR support existed (or
     * with model events bypassed) get backfilled the first time they are
     * viewed.
     */
    public function ensureQrCode(Lot $lot): Lot
    {
        $identityCreated = false;
        if (! $lot->public_traceability_token) {
            // Claim the identity only when still missing so two profile
            // requests cannot replace one another's public token.
            Lot::query()->whereKey($lot->getKey())
                ->whereNull('public_traceability_token')
                ->update(['public_traceability_token' => (string) Str::uuid()]);
            $lot->refresh();
            $identityCreated = true;
        }

        if ($identityCreated || ! $lot->qr_code) {
            $lot->forceFill(['qr_code' => QrCodeHelper::forLot($lot)])->saveQuietly();
        }

        return $lot;
    }

    /**
     * Update a lot from validated payload data. A new image replaces the
     * existing one; omitting it leaves the current image untouched.
     * `flavor_ids`, if present, is synced onto the lot's flavor-notes
     * many-to-many relation rather than mass-assigned as a plain column.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Lot $lot, array $validated, ?UploadedFile $image = null): Lot
    {
        $flavorIds = $validated['flavor_ids'] ?? null;
        unset($validated['flavor_ids']);

        return DB::transaction(function () use ($lot, $validated, $image, $flavorIds): Lot {
            $lockedLot = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            $quantityBags = (int) ($validated['quantity_bags'] ?? $lockedLot->quantity_bags);
            $bagWeightKg = $validated['bag_weight_kg'] ?? $lockedLot->bag_weight_kg;
            $nextNetWeightHundredths = $quantityBags * WeightMath::toHundredths($bagWeightKg);
            $allocatedHundredths = WeightMath::toHundredths(LotBatch::query()
                ->where('lot_id', $lockedLot->id)
                ->lockForUpdate()
                ->sum('allocation_kg'));

            if ($lockedLot->lotBatches()->exists() && $allocatedHundredths > $nextNetWeightHundredths) {
                throw ValidationException::withMessages([
                    'quantity_bags' => sprintf(
                        'Lot weight (%s kg) cannot be less than the %s kg already allocated from its batches.',
                        WeightMath::fromHundredths($nextNetWeightHundredths),
                        WeightMath::fromHundredths($allocatedHundredths),
                    ),
                ]);
            }

            $lockedLot->update([
                ...$validated,
                'net_weight_kg' => WeightMath::fromHundredths($nextNetWeightHundredths),
                'image' => $image ? ImageUploadHelper::store($image, 'lots') : $lockedLot->image,
            ]);

            if ($flavorIds !== null) {
                $lockedLot->flavors()->sync($flavorIds);
            }

            return $lockedLot->refresh();
        });
    }

    /**
     * Delete a lot.
     */
    public function destroy(Lot $lot): void
    {
        DB::transaction(function () use ($lot): void {
            $lockedLot = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            if ($lockedLot->lotBatches()->exists()) {
                throw ValidationException::withMessages([
                    'lot' => 'This lot has batch traceability links and cannot be deleted. Preserve or reconcile its links before removal.',
                ]);
            }

            $lockedLot->delete();
        });
    }

    /**
     * Generate a unique, human-readable lot number (e.g. LOT-2026-AB12CD).
     */
    private function generateLotNumber(): string
    {
        do {
            $number = sprintf('LOT-%d-%s', now()->year, strtoupper(Str::random(6)));
        } while (Lot::query()->where('lot_number', $number)->exists());

        return $number;
    }

    /**
     * Link a lot to a batch via the lot_batch pivot table, denormalizing
     * the batch's number and snapshotting the lot's own net weight as the
     * allocation drawn from that batch.
     */
    public function attachBatch(Lot $lot, Batch $batch, int $userId, float $allocationKg): LotBatch
    {
        return DB::transaction(function () use ($lot, $batch, $userId, $allocationKg): LotBatch {
            $lockedLot = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            $lockedBatches = $this->lockAndValidateAssignableBatches(
                [$batch->id],
                $userId,
                $lockedLot->inventory_id,
                $lockedLot->user_id,
                'batch_number',
            );
            $lockedBatch = $lockedBatches->firstOrFail();
            if (LotBatch::query()->where('lot_id', $lockedLot->id)->where('batch_id', $lockedBatch->id)->exists()) {
                throw ValidationException::withMessages([
                    'batch_number' => "Batch {$lockedBatch->batch_number} is already linked to this lot.",
                ]);
            }
            $allocatedHundredths = WeightMath::toHundredths(LotBatch::query()
                ->where('lot_id', $lockedLot->id)
                ->lockForUpdate()
                ->sum('allocation_kg'));
            $remainingLotHundredths = WeightMath::toHundredths($lockedLot->net_weight_kg) - $allocatedHundredths;
            $allocationHundredths = WeightMath::toHundredths($allocationKg);

            if ($allocationHundredths <= 0) {
                throw ValidationException::withMessages([
                    'allocation_kg' => 'Enter an allocation greater than zero.',
                ]);
            }

            $availableBatchHundredths = $this->remainingBatchWeightHundredths($lockedBatch);
            if ($allocationHundredths > $availableBatchHundredths) {
                throw ValidationException::withMessages([
                    'allocation_kg' => sprintf('Only %s kg remains unallocated from this batch.', WeightMath::fromHundredths($availableBatchHundredths)),
                ]);
            }

            if ($allocationHundredths > $remainingLotHundredths) {
                throw ValidationException::withMessages([
                    'allocation_kg' => sprintf('Only %s kg remains unallocated for this lot.', WeightMath::fromHundredths(max($remainingLotHundredths, 0))),
                ]);
            }

            return $this->persistBatchAssignment($lockedLot, $lockedBatch, $userId, $allocationKg);
        });
    }

    /**
     * Resolve a batch by its batch_number and link it to a lot — used by
     * the "Attach Batch" modal on the lot profile page.
     */
    public function attachBatchByNumber(Lot $lot, string $batchNumber, int $userId, float $allocationKg): LotBatch
    {
        $batch = $this->batches->findByNumber($batchNumber);

        if (! $batch) {
            throw ValidationException::withMessages([
                'batch_number' => 'No batch with that number was found.',
            ]);
        }

        return $this->attachBatch($lot, $batch, $userId, $allocationKg);
    }

    /**
     * Keep lot-to-batch links as traceability history. Corrections require
     * a controlled reconciliation process, not ordinary unlinking.
     */
    public function detachBatch(Lot $lot, Batch $batch): void
    {
        throw ValidationException::withMessages([
            'batch' => 'Lot–batch links are retained for traceability and cannot be deleted. Use the controlled reconciliation process for a correction.',
        ]);
    }

    /**
     * Lock and validate batches before any lot or relationship records are written.
     *
     * @param  array<int, int|string>  $batchIds
     * @return Collection<int, Batch>
     */
    private function lockAndValidateAssignableBatches(
        array $batchIds,
        int $actorId,
        ?int $inventoryId,
        int $lotOwnerId,
        string $errorKey = 'batch_ids',
    ): Collection
    {
        if ($batchIds === []) {
            return new Collection();
        }

        $ids = collect($batchIds)
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false && $id > 0)
            ->values();

        if ($ids->count() !== count($batchIds) || $ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                $errorKey => 'Remove invalid or duplicate batch selections and try again.',
            ]);
        }

        $normalizedIds = $ids->sort()->values()->all();
        $batches = Batch::query()
            ->whereIn('id', $normalizedIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($batches->count() !== count($normalizedIds)) {
            throw ValidationException::withMessages([
                $errorKey => 'One or more selected batches could not be found.',
            ]);
        }

        $isAdmin = User::query()->find($actorId)?->isAdmin() ?? false;

        foreach ($batches as $batch) {
            if (! Batch::isEligibleForLot($batch->status)) {
                throw ValidationException::withMessages([
                    $errorKey => "Batch {$batch->batch_number} is not eligible for lot assignment.",
                ]);
            }

            if ($this->remainingBatchWeightHundredths($batch) <= 0) {
                throw ValidationException::withMessages([
                    $errorKey => "Batch {$batch->batch_number} has no unallocated weight remaining.",
                ]);
            }

            $belongsToInventory = $inventoryId !== null
                ? (int) $batch->inventory_id === $inventoryId
                : ($batch->inventory_id === null && ($isAdmin || (int) $batch->user_id === $lotOwnerId));

            if (! $belongsToInventory) {
                throw ValidationException::withMessages([
                    $errorKey => "Batch {$batch->batch_number} is outside this inventory or account.",
                ]);
            }
        }

        return $batches;
    }

    /**
     * Ensure selected batch capacity covers the lot weight, then assign
     * persisted hundredths of kilograms without floating-point arithmetic.
     *
     * @param  Collection<int, Batch>  $batches
     */
    private function assertAllocationsFitLot(Collection $batches, int $lotWeightHundredths): void
    {
        if ($batches->isEmpty()) {
            return;
        }

        if ($lotWeightHundredths <= 0) {
            throw ValidationException::withMessages(['batch_ids' => 'Lot weight must be greater than zero.']);
        }

        $selectedCapacityHundredths = $batches->sum(fn (Batch $batch): int => $this->remainingBatchWeightHundredths($batch));
        if ($selectedCapacityHundredths < $lotWeightHundredths) {
            throw ValidationException::withMessages([
                'batch_ids' => sprintf(
                    'Selected batches contain %s kg, less than this lot’s %s kg.',
                    WeightMath::fromHundredths($selectedCapacityHundredths),
                    WeightMath::fromHundredths($lotWeightHundredths),
                ),
            ]);
        }
    }

    /**
     * @param  Collection<int, Batch>  $batches
     */
    private function persistBatchAssignments(Lot $lot, Collection $batches, int $userId, float $lotWeightKg): void
    {
        $remainingAllocation = WeightMath::toHundredths($lotWeightKg);

        foreach ($batches->values() as $batch) {
            $batchCapacity = $this->remainingBatchWeightHundredths($batch);
            $allocation = min($batchCapacity, $remainingAllocation);

            if ($allocation <= 0 || $allocation > $batchCapacity) {
                throw ValidationException::withMessages([
                    'batch_ids' => "The selected batches cannot provide a valid allocation for {$batch->batch_number}.",
                ]);
            }

            $this->persistBatchAssignment($lot, $batch, $userId, WeightMath::fromHundredths($allocation));
            $remainingAllocation -= $allocation;
            if ($remainingAllocation === 0) {
                break;
            }
        }

        if ($remainingAllocation !== 0) {
            throw ValidationException::withMessages(['batch_ids' => 'Batch allocations do not equal the lot weight.']);
        }
    }

    private function persistBatchAssignment(Lot $lot, Batch $batch, int $userId, float|string $allocationKg): LotBatch
    {
        $lotBatch = LotBatch::query()->create([
            'lot_id' => $lot->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'allocation_kg' => WeightMath::fromHundredths(WeightMath::toHundredths($allocationKg)),
            'previous_batch_status' => $batch->status,
            'user_id' => $userId,
        ]);

        $batch->update(['status' => Batch::STATUS_ASSIGNED_TO_LOT]);
        $this->lotBatchFarmCollections->syncForLotBatch($lot, $batch);

        return $lotBatch;
    }

    /** Return batch weight not already allocated to any lot, in hundredths of kg. */
    private function remainingBatchWeightHundredths(Batch $batch): int
    {
        $batchWeight = WeightMath::toHundredths($batch->weight);
        $allocated = WeightMath::toHundredths($batch->lotBatches()->sum('allocation_kg'));

        return max($batchWeight - $allocated, 0);
    }

    /**
     * Create a lot allocated from a specific batch — validates the
     * allocation against the batch's remaining (unallocated) quantity and
     * requires the batch to have a resolvable source farm.
     *
     * @param  array<string, mixed>  $data
     * @return array{lot: Lot, fully_allocated: bool, market: bool|null}
     */
    public function createFromBatch(array $data, ?UploadedFile $image, Batch $batch, int $userId, ?int $inventoryId = null): array
    {
        return DB::transaction(function () use ($data, $image, $batch, $userId, $inventoryId): array {
            $batch = $this->lockAndValidateAssignableBatches([$batch->id], $userId, $inventoryId, $userId, 'batch')->firstOrFail();
            $metrics = $this->batchMetrics($batch);

            if (! $metrics['source_farm']) {
                throw ValidationException::withMessages([
                    'batch' => 'This batch must be linked to at least one farm collection before a lot can be created.',
                ]);
            }

            $allocationHundredths = WeightMath::toHundredths($data['allocation_kg']);
            $batchWeightHundredths = $this->remainingBatchWeightHundredths($batch);
            if ($allocationHundredths <= 0 || $allocationHundredths > $batchWeightHundredths) {
                throw ValidationException::withMessages([
                    'allocation_kg' => sprintf('Lot allocation must be greater than zero and cannot exceed the batch weight of %s kg.', WeightMath::fromHundredths($batchWeightHundredths)),
                ]);
            }

            $lot = Lot::query()->create([
                'user_id' => $userId,
                'inventory_id' => $inventoryId,
                'lot_number' => $data['lot_number'],
                'lot_name' => $data['lot_name'] ?? null,
                'description' => $data['description'] ?? null,
                'image' => ImageUploadHelper::store($image, 'lots'),
                'process' => $data['process'],
                'grade' => $data['grade'],
                'variety' => $data['variety'] ?? $batch->variety,
                'origin' => $data['origin'] ?? $metrics['source_farm']?->country,
                'region' => $data['region'] ?? ($metrics['source_farm']?->region ?: $metrics['source_farm']?->district),
                'year_of_harvest' => $data['year_of_harvest'] ?? null,
                'moisture' => $data['moisture'] ?? null,
                'defects_percentage' => $data['defects_percentage'] ?? null,
                'screen' => $data['screen'] ?? null,
                'quantity_bags' => $data['quantity_bags'],
                'bag_weight_kg' => $data['bag_weight_kg'],
                'packaging_type' => $data['packaging_type'],
                'net_weight_kg' => WeightMath::fromHundredths($allocationHundredths),
                'price' => $data['price'] ?? null,
                'quality_score' => $data['quality_score'] ?? $batch->cup_score,
                'acidity' => $data['acidity'] ?? null,
                'body' => $data['body'] ?? null,
                'flavor' => $data['flavor'] ?? null,
                'aroma' => $data['aroma'] ?? null,
                'balance' => $data['balance'] ?? null,
                'aftertaste' => $data['aftertaste'] ?? null,
                'status' => $this->resolveLotStatus($data['submission_intent'] ?? 'create'),
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['flavor_ids'])) {
                $lot->flavors()->sync($data['flavor_ids']);
            }

            $this->attachBatch($lot, $batch, $userId, (float) $data['allocation_kg']);
            $this->blockchain->commitLot($lot, $userId);

            $market = null;
            if (! empty($data['publish_as_offer'])) {
                $market = $this->publish($lot, User::query()->findOrFail($userId), [
                    'title' => $lot->lot_name ?: $lot->lot_number,
                    'description' => $lot->description,
                    'quantity' => $data['offered_quantity'],
                    'available_quantity' => $data['offered_quantity'],
                    'unit' => 'kg',
                    'currency' => $data['offer_currency'],
                    'price_per_unit' => $data['price'],
                    'pricing_type' => $data['pricing_type'],
                    'minimum_order_quantity' => $data['minimum_order_quantity'] ?? null,
                    'payment_terms' => $data['offer_payment_terms'] ?? null,
                    'delivery_location' => $data['delivery_location'] ?? null,
                    'available_from' => $data['expected_availability_date'] ?? null,
                    'incoterm' => $data['offer_incoterm'] ?? null,
                    'offer_expires_at' => $data['offer_expires_at'] ?? null,
                    'commercial_notes' => $data['commercial_notes'] ?? null,
                ]);
            }

            return [
                'lot' => $this->ensureQrCode($lot),
                'fully_allocated' => $allocationHundredths >= $batchWeightHundredths,
                'market' => $market,
            ];
        });
    }

    /**
     * Resolve the source farm plus current allocation numbers for a batch.
     *
     * @return array{source_farm: ?Farm, allocated_kg: float, remaining_kg: float}
     */
    public function batchMetrics(Batch $batch): array
    {
        $batch->loadMissing(['batchFarmCollections.farmCollection.farm', 'lotBatches']);

        $sourceFarm = $this->batchSourceFarm($batch);
        $allocatedQtyKg = $this->allocatedQuantityKg($batch);
        $remainingQtyKg = max(round((float) $batch->weight - $allocatedQtyKg, 2), 0.0);

        return [
            'source_farm' => $sourceFarm,
            'allocated_kg' => $allocatedQtyKg,
            'remaining_kg' => $remainingQtyKg,
        ];
    }

    /**
     * Resolve the farm a batch was sourced from, via the
     * batch_farm_collection pivot table (a batch may draw from more than
     * one farm collection; the first linked collection's farm is treated
     * as the primary source).
     */
    private function batchSourceFarm(Batch $batch): ?Farm
    {
        return $batch->batchFarmCollections
            ->first(fn ($link) => $link->farmCollection?->farm)
            ?->farmCollection
            ?->farm;
    }

    /**
     * Calculate the quantity already allocated to lots from this batch,
     * via the lot_batch pivot table's allocation_kg column.
     */
    private function allocatedQuantityKg(Batch $batch): float
    {
        $lotBatches = $batch->relationLoaded('lotBatches')
            ? $batch->lotBatches
            : $batch->lotBatches()->get();

        return round((float) $lotBatches->sum('allocation_kg'), 2);
    }

    /**
     * Fetch active processing methods from metadata.
     *
     * @return Collection<int, ProcessingMetadata>
     */
    public function processingMethodOptions(): Collection
    {
        return ProcessingMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Fetch active crop varieties from metadata.
     *
     * @return Collection<int, CropVarietyMetadata>
     */
    public function varietyOptions(): Collection
    {
        return CropVarietyMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Active flavor-note options for the lot cupping-profile forms.
     */
    public function activeFlavorOptions(): Collection
    {
        return FlavorMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name']);
    }

    /**
     * Resolve a flavor_metadata slug to its display name, if it still exists.
     */
    private function flavorNameFor(string $slug): ?string
    {
        return FlavorMetadata::query()->where('slug', $slug)->value('name');
    }

    /**
     * Active body options for the lot cupping-profile forms.
     */
    public function activeBodyOptions(): Collection
    {
        return BodyMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name']);
    }

    /**
     * Resolve a body_metadata slug to its display name, if it still exists.
     */
    private function bodyNameFor(string $slug): ?string
    {
        return BodyMetadata::query()->where('slug', $slug)->value('name');
    }

    /**
     * Active acidity options for the lot cupping-profile forms.
     */
    public function activeAcidityOptions(): Collection
    {
        return AcidityMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name']);
    }

    /**
     * Resolve an acidity_metadata slug to its display name, if it still exists.
     */
    private function acidityNameFor(string $slug): ?string
    {
        return AcidityMetadata::query()->where('slug', $slug)->value('name');
    }

    /**
     * Active aftertaste options for the lot cupping-profile forms.
     */
    public function activeAftertasteOptions(): Collection
    {
        return AftertasteMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name']);
    }

    /**
     * Resolve an aftertaste_metadata slug to its display name, if it still exists.
     */
    private function aftertasteNameFor(string $slug): ?string
    {
        return AftertasteMetadata::query()->where('slug', $slug)->value('name');
    }

    /**
     * Active aroma options for the lot cupping-profile forms.
     */
    public function activeAromaOptions(): Collection
    {
        return AromaMetadata::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name']);
    }

    /**
     * Resolve an aroma_metadata slug to its display name, if it still exists.
     */
    private function aromaNameFor(string $slug): ?string
    {
        return AromaMetadata::query()->where('slug', $slug)->value('name');
    }

    /**
     * Resolve a lot's six cupping fields to their display values — the
     * metadata-backed ones (acidity/body/flavor/aroma/aftertaste) to
     * their names, balance to a plain number. Shared by anywhere that
     * needs a lot's sensory profile (traceability, product listings)
     * so the slug→name lookups aren't re-derived per caller.
     *
     * @return array<string, mixed>
     */
    public function cuppingProfileFor(?Lot $lot): array
    {
        return [
            'acidity' => $lot?->acidity ? ($this->acidityNameFor($lot->acidity) ?? $lot->acidity) : null,
            'body' => $lot?->body ? ($this->bodyNameFor($lot->body) ?? $lot->body) : null,
            'flavor' => $lot?->flavor ? ($this->flavorNameFor($lot->flavor) ?? $lot->flavor) : null,
            'aroma' => $lot?->aroma ? ($this->aromaNameFor($lot->aroma) ?? $lot->aroma) : null,
            'balance' => $this->toFloat($lot?->balance),
            'aftertaste' => $lot?->aftertaste ? ($this->aftertasteNameFor($lot->aftertaste) ?? $lot->aftertaste) : null,
        ];
    }

    /**
     * Resolve the lot status from the submission intent.
     */
    private function resolveLotStatus(string $intent): string
    {
        return match ($intent) {
            'draft' => 'draft',
            'create_and_tokenise' => 'tokenisation_ready',
            'create_and_list' => 'listing_ready',
            default => 'ready',
        };
    }

    /**
     * Publish a lot to the live market. The listing's sellable fields
     * (title, quantity, price, etc.) come from the validated form data —
     * the caller pre-fills it from the lot, but may adjust it before
     * publishing (e.g. listing less than the lot's full net weight).
     * Returns false if it's already published rather than throwing, so
     * the controller can surface a plain "already published" message.
     *
     * @param  array<string, mixed>  $data
     */
    public function publish(Lot $lot, User $user, array $data): bool
    {
        return DB::transaction(function () use ($lot, $user, $data): bool {
            $lot = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            $isExistingDraft = strtolower((string) $lot->status) === 'draft';
            if ((! $lot->isMarketEligible() && ! $isExistingDraft)
                || ((int) $lot->user_id !== (int) $user->id && ! $user->isAdmin())
                || $lot->net_weight_kg === null
                || WeightMath::toHundredths($lot->net_weight_kg) <= 0) {
                throw ValidationException::withMessages(['lot' => 'Only an eligible physical lot owned by this seller can be published.']);
            }
            if (Market::query()->where('lot_id', $lot->id)->exists()) {
                return false;
            }

            // Keep the public identity stable across market state changes.
            $this->ensureQrCode($lot);

            $quantityHundredths = WeightMath::toHundredths($data['quantity']);
            $availableHundredths = WeightMath::toHundredths($data['available_quantity'] ?? $data['quantity']);
            $reservedHundredths = WeightMath::toHundredths($data['reserved_quantity'] ?? 0);
            $lotWeightHundredths = $lot->net_weight_kg === null
                ? null
                : WeightMath::toHundredths($lot->net_weight_kg);
            if ($quantityHundredths <= 0 || ($lotWeightHundredths !== null && $quantityHundredths > $lotWeightHundredths)) {
                throw ValidationException::withMessages(['offered_quantity' => "Offered quantity must be greater than zero and cannot exceed the lot's recorded weight."]);
            }
            if ($availableHundredths <= 0) {
                throw ValidationException::withMessages(['available_quantity' => 'A live listing must have positive available quantity.']);
            }
            if ($availableHundredths + $reservedHundredths > $quantityHundredths) {
                throw ValidationException::withMessages(['reserved_quantity' => 'Available and reserved quantity cannot exceed the listed quantity.']);
            }
            if (isset($data['minimum_order_quantity'])
                && WeightMath::toHundredths($data['minimum_order_quantity']) > $quantityHundredths) {
                throw ValidationException::withMessages(['minimum_order_quantity' => 'The minimum order cannot exceed the offered quantity.']);
            }

            Market::query()->create([
                'lot_id' => $lot->id,
                'user_id' => $lot->user_id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'quantity' => $data['quantity'],
                'available_quantity' => $data['available_quantity'] ?? $data['quantity'],
                'reserved_quantity' => $data['reserved_quantity'] ?? null,
                'unit' => $data['unit'] ?? 'kg',
                'currency' => $data['currency'] ?? 'USD',
                'price_per_unit' => $data['price_per_unit'],
                'pricing_type' => $data['pricing_type'] ?? 'fixed',
                'minimum_order_quantity' => $data['minimum_order_quantity'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'delivery_location' => $data['delivery_location'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'delivery_method' => $data['delivery_method'] ?? null,
                'incoterm' => $data['incoterm'] ?? null,
                'dispatch' => $data['dispatch'] ?? null,
                'transport_arrangement' => $data['transport_arrangement'] ?? null,
                'insurance_arrangement' => $data['insurance_arrangement'] ?? null,
                'status' => 'live',
                'is_featured' => $data['is_featured'] ?? false,
                'is_public' => $data['is_public'] ?? true,
                'metadata' => array_filter([
                    ...($data['metadata'] ?? []),
                    'origin' => $lot->origin,
                    'type' => $lot->variety,
                    'process' => $lot->process,
                    'quality_score' => $lot->quality_score,
                    'image' => $lot->image,
                    'grade' => $lot->grade,
                    'crop_year' => $lot->year_of_harvest,
                    'offer_expires_at' => $data['offer_expires_at'] ?? null,
                    'commercial_notes' => $data['commercial_notes'] ?? null,
                ], fn ($value) => $value !== null),
            ]);

            if (strtolower((string) $lot->status) !== 'listing_ready') {
                $lot->update(['status' => 'listing_ready']);
            }

            return true;
        });
    }

    /** Withdraw a lot's market listing without erasing offer history. */
    public function unpublish(Lot $lot): void
    {
        DB::transaction(function () use ($lot): void {
            $market = Market::query()->where('lot_id', $lot->id)->lockForUpdate()->first();

            if ($market) {
                $market->update(['status' => 'withdrawn']);
            }
        });
    }

    /**
     * Resolve the batch a lot was primarily sourced from, via the
     * lot_batch pivot table (a lot may link to more than one batch; the
     * first linked batch is treated as the primary source for display).
     */
    public function primaryBatch(Lot $lot): ?Batch
    {
        return $lot->lotBatches()->with('batch')->first()?->batch;
    }

    /**
     * Shape the full traceability payload for a lot: the lot itself, every
     * batch it draws from, and for each batch the farm collections, farms,
     * and farmers behind it, plus the users who recorded each step. A
     * chronological `timeline` is assembled for the journey visualisation,
     * alongside aggregate `stats` for the summary strip.
     *
     * Expects the lot to be loaded with:
     * lotBatches.batch.batchFarmCollections.farmCollection.farm.owners.user,
     * lotBatches.batch.user, user.
     *
     * @return array<string, mixed>
     */
    public function traceabilityData(Lot $lot): array
    {
        $this->ensureQrCode($lot);

        $timeline = [];
        $allCollections = collect();
        $allFarmers = collect();
        $allFarms = collect();
        $farmIds = [];

        $batches = $lot->lotBatches
            ->map(function (LotBatch $lotBatch) use (&$timeline, &$allCollections, &$allFarmers, &$allFarms, &$farmIds): ?array {
                $batch = $lotBatch->batch;

                if (! $batch) {
                    return null;
                }

                $collections = $batch->batchFarmCollections
                    ->map(fn ($link) => $this->formatCollection($link, $batch))
                    ->filter()
                    ->values();

                $farms = $collections->pluck('farm')->filter()->unique('id')->values()->all();
                $farmers = $collections->flatMap(fn ($c) => $c['farm']['farmers'] ?? [])->unique('id')->values()->all();

                foreach ($collections as $collection) {
                    $allCollections->push($collection);
                    if ($collection['farm']) {
                        $farmIds[$collection['farm']['id']] = true;
                        $allFarms->push($collection['farm']);
                        foreach ($collection['farm']['farmers'] ?? [] as $farmer) {
                            $allFarmers->push($farmer);
                        }
                    }
                    $timeline[] = [
                        'stage' => 'collection',
                        'date' => $collection['collection_date'] ?? $collection['created_at'],
                        'title' => $collection['farm'] ? 'Collected at '.$collection['farm']['name'] : 'Farm collection '.$collection['collection_code'],
                        'subtitle' => $collection['collection_code'],
                        'href' => route('farm-collection.show', $collection['id']),
                    ];
                }

                $timeline[] = [
                    'stage' => 'batching',
                    'date' => $batch->processing_date?->toDateString() ?? $batch->created_at?->toDateString(),
                    'title' => 'Batch '.$batch->batch_number.' processed',
                    'subtitle' => $batch->processing_method,
                    'href' => route('batch.show', $batch->id),
                ];

                return [
                    'id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'variety' => $batch->variety,
                    'processing_method' => $batch->processing_method,
                    'drying_method' => $batch->drying_method,
                    'moisture_content' => $this->toFloat($batch->moisture_content),
                    'cup_score' => $this->toFloat($batch->cup_score),
                    'weight_kg' => $this->toFloat($batch->weight),
                    'screen_size' => $batch->screen_size,
                    'warehouse_location' => $batch->warehouse_location,
                    'processing_date' => $batch->processing_date?->format('d M Y'),
                    'status' => $batch->status,
                    'recorded_by' => $this->person($batch->user),
                    'allocation_kg' => $this->toFloat($lotBatch->allocation_kg),
                    'collections' => $collections->all(),
                    'farms' => $farms,
                    'farmers' => $farmers,
                ];
            })
            ->filter()
            ->values();

        $timeline[] = [
            'stage' => 'lotting',
            'date' => $lot->created_at?->toDateString(),
            'title' => 'Lot '.$lot->lot_number.' created',
            'subtitle' => $lot->process,
            'href' => route('lot.show', $lot->id),
        ];

        if ($lot->blockchain) {
            $timeline[] = [
                'stage' => 'blockchain',
                'date' => $lot->blockchain->committed_at?->toDateString() ?? $lot->blockchain->created_at?->toDateString(),
                'title' => 'Committed to the blockchain',
                'subtitle' => 'Block #'.$lot->blockchain->block_number,
                'href' => null,
            ];
        }

        // Order the journey oldest → newest so it reads as a forward trace.
        $timeline = collect($timeline)
            ->filter(fn ($e) => ! empty($e['date']))
            ->sortBy(fn ($e) => strtotime((string) $e['date']) ?: 0)
            ->values()
            ->all();

        return [
            'lot' => [
                'id' => $lot->id,
                'lot_number' => $lot->lot_number,
                'lot_name' => $lot->lot_name,
                'description' => $lot->description,
                'status' => $lot->status,
                'process' => $lot->process,
                'grade' => $lot->grade,
                'variety' => $lot->variety,
                'origin' => $lot->origin,
                'region' => $lot->region,
                'altitude' => $this->toFloat($lot->altitude),
                'year_of_harvest' => $lot->year_of_harvest,
                'moisture' => $this->toFloat($lot->moisture),
                'defects_percentage' => $this->toFloat($lot->defects_percentage),
                'screen' => $lot->screen,
                'net_weight_kg' => $this->toFloat($lot->net_weight_kg),
                'quantity_bags' => $lot->quantity_bags,
                'bag_weight_kg' => $this->toFloat($lot->bag_weight_kg),
                'quality_score' => $this->toFloat($lot->quality_score),
                ...$this->cuppingProfileFor($lot),
                'flavors' => $lot->relationLoaded('flavors') ? $lot->flavors->pluck('name')->all() : [],
                'price' => $this->toFloat($lot->price),
                'currency' => $lot->currency,
                'packaging_type' => $lot->packaging_type,
                'image' => $lot->image,
                'created_at' => $lot->created_at?->format('d M Y'),
                'qr_code' => $lot->qr_code,
                'qr_url' => QrCodeHelper::lotUrl($lot),
                'recorded_by' => $this->person($lot->user),
            ],
            'blockchain' => $lot->blockchain ? BlockchainResource::make($lot->blockchain)->resolve() : null,
            'batches' => $batches->all(),
            'farms' => $allFarms->unique('id')->values()->all(),
            'timeline' => $timeline,
            'stats' => [
                'batches' => $batches->count(),
                'collections' => $allCollections->count(),
                'farms' => count($farmIds),
                'farmers' => $allFarmers->unique('id')->count(),
            ],
        ];
    }

    /**
     * Format a single farm-collection link (from the batch_farm_collection
     * pivot) together with its farm and that farm's farmers.
     *
     * @return array<string, mixed>|null
     */
    private function formatCollection($link, Batch $batch): ?array
    {
        $collection = $link->farmCollection;

        if (! $collection) {
            return null;
        }

        return [
            'id' => $collection->id,
            'collection_code' => $collection->collection_code,
            'collection_date' => $collection->collection_date?->format('d M Y'),
            'coffee_type' => $collection->coffee_type,
            'variety' => $collection->variety,
            'harvest_season' => $collection->harvest_season,
            'quantity' => $this->toFloat($collection->quantity),
            'unit' => $collection->unit,
            'initial_grade' => $collection->initial_grade,
            'initial_moisture' => $this->toFloat($collection->initial_moisture),
            'initial_quality_score' => $this->toFloat($collection->initial_quality_score),
            'status' => $collection->status,
            'recorded_by' => $this->person($collection->user),
            'created_at' => $collection->created_at?->toDateString(),
            'batch_number' => $batch->batch_number,
            'farm' => $this->formatFarm($collection->farm),
        ];
    }

    /**
     * Format a farm with its location, agronomy metadata, and farmers.
     *
     * @return array<string, mixed>|null
     */
    private function formatFarm(?Farm $farm): ?array
    {
        if (! $farm) {
            return null;
        }

        return [
            'id' => $farm->id,
            'name' => $farm->name,
            'farm_code' => $farm->farm_code,
            'country' => $farm->country,
            'region' => $farm->region,
            'district' => $farm->district,
            'village' => $farm->village,
            'location' => $this->farmLocation($farm),
            'latitude' => $farm->latitude,
            'longitude' => $farm->longitude,
            'elevation_m' => $farm->elevation !== null ? (int) round($farm->elevation) : null,
            'coffee_area_ha' => $farm->coffee_area,
            'coffee_type' => $farm->coffee_type,
            'soil_type' => $farm->soil_type,
            // "Farmers" here means the farm's owner(s) of record (via
            // user_farm_ownership) — the farmers_farms pivot this used to
            // read from was removed; Farmer records now belong to a
            // Cooperative, not a Farm, so they're no longer the right
            // source for "who works this farm".
            'farmers' => $farm->owners->map(fn (UserFarmOwnership $ownership): array => [
                'id' => $ownership->user_id,
                'name' => $ownership->user?->name,
                'ownership_percentage' => $this->toFloat($ownership->ownership_percentage),
                'is_primary' => (bool) $ownership->is_primary,
            ])->all(),
        ];
    }

    /**
     * Build a human-readable "District, Region, Country" location string.
     */
    private function farmLocation(Farm $farm): string
    {
        return collect([$farm->district, $farm->region, $farm->country])
            ->filter()
            ->implode(', ');
    }

    /**
     * Format a user as a simple {id, name} recorder reference.
     *
     * @return array{id: int, name: string}|null
     */
    private function person($user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }

    /**
     * Cast a nullable decimal-ish value to a float (or null).
     */
    private function toFloat($value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    /**
     * Get a base query builder for lot requests.
     */
    public function requestsQuery(): Builder
    {
        return LotRequest::query();
    }

    /**
     * Get a paginated, searchable/filterable list of lot requests.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginatedRequests(array $filters): LengthAwarePaginator
    {
        return LotRequest::with('user')
            ->when($filters['search'] ?? null, function (Builder $q, string $s): void {
                $q->where('crop_type', 'like', "%{$s}%")
                    ->orWhere('variety', 'like', "%{$s}%")
                    ->orWhere('grade', 'like', "%{$s}%");
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($filters['crop_type'] ?? null, fn (Builder $q, string $c) => $q->where('crop_type', $c))
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * Submit a new lot request.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRequest(array $data, int $userId): LotRequest
    {
        return LotRequest::create([...$data, 'user_id' => $userId]);
    }

    /**
     * Update an existing lot request.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRequest(LotRequest $lotRequest, array $data): LotRequest
    {
        $lotRequest->update($data);

        return $lotRequest;
    }

    /**
     * Delete a lot request.
     */
    public function destroyRequest(LotRequest $lotRequest): void
    {
        $lotRequest->delete();
    }
}
