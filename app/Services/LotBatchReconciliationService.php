<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\LotBatch;
use App\Models\LotBatchReconciliationReview;
use App\Models\Lot;
use App\Support\WeightMath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LotBatchReconciliationService
{
    /** Conflict relationship rows only; source allocations are never changed here. */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = $this->conflicts()
            ->with([
                'batch.lotBatches.lot',
                'lot.lotBatches.batch',
                'reconciliationReviews.administrator',
            ])
            ->when(($filters['batch'] ?? '') !== '', function (Builder $query) use ($filters): void {
                $term = trim($filters['batch']);
                $query->whereHas('batch', fn (Builder $batch) => $batch->where('batch_number', 'like', "%{$term}%"));
            })
            ->when(($filters['lot'] ?? '') !== '', function (Builder $query) use ($filters): void {
                $term = trim($filters['lot']);
                $query->whereHas('lot', fn (Builder $lot) => $lot->where('lot_number', 'like', "%{$term}%"));
            })
            ->when(($filters['review_status'] ?? 'all') !== 'all', function (Builder $query) use ($filters): void {
                if ($filters['review_status'] === 'reviewed') {
                    $query->whereHas('reconciliationReviews');
                } elseif ($filters['review_status'] === 'unreviewed') {
                    $query->whereDoesntHave('reconciliationReviews');
                }
            })
            ->when(($filters['conflict_status'] ?? 'all') !== 'all', function (Builder $query) use ($filters): void {
                match ($filters['conflict_status']) {
                    'duplicate_batch' => $query->whereRaw('(SELECT COUNT(*) FROM lot_batch lb2 WHERE lb2.batch_id = lot_batch.batch_id) > 1'),
                    'batch_overallocated' => $query->whereRaw('COALESCE((SELECT SUM(lb3.allocation_kg) FROM lot_batch lb3 WHERE lb3.batch_id = lot_batch.batch_id), 0) > COALESCE((SELECT b2.weight FROM batches b2 WHERE b2.id = lot_batch.batch_id), 0)'),
                    'lot_overallocated' => $query->whereRaw('COALESCE((SELECT SUM(lb4.allocation_kg) FROM lot_batch lb4 WHERE lb4.lot_id = lot_batch.lot_id), 0) > COALESCE((SELECT l2.net_weight_kg FROM lots l2 WHERE l2.id = lot_batch.lot_id), 0)'),
                    default => null,
                };
            })
            ->orderByDesc('lot_batch.created_at')
            ->orderByDesc('lot_batch.id');

        return $query->paginate($perPage)->withQueryString()->through(fn (LotBatch $link): array => $this->present($link));
    }

    public function recordDecision(LotBatch $link, int $adminId, string $decision, string $reason, bool $confirmed, ?string $proposedAllocationKg = null): LotBatchReconciliationReview
    {
        if (! $confirmed) {
            throw ValidationException::withMessages(['confirmed' => 'Confirm the review decision before recording it.']);
        }

        if (! in_array($decision, ['confirm_valid', 'investigate', 'correction_approved', 'removal_approved'], true)) {
            throw ValidationException::withMessages(['decision' => 'Select a supported review decision.']);
        }

        return DB::transaction(function () use ($link, $adminId, $decision, $reason, $proposedAllocationKg): LotBatchReconciliationReview {
            $locator = DB::table('lot_batch')->where('id', $link->id)->first(['id', 'lot_id', 'batch_id']);
            if (! $locator) {
                throw ValidationException::withMessages(['relationship' => 'This historical relationship no longer exists.']);
            }

            // Match assignment lock order (lot, then batch, then relationship)
            // so the review snapshot cannot deadlock against an attachment.
            $lot = Lot::query()->lockForUpdate()->findOrFail($locator->lot_id);
            $batch = Batch::query()->lockForUpdate()->findOrFail($locator->batch_id);
            $locked = LotBatch::query()->lockForUpdate()->findOrFail($locator->id);
            $batchLinks = LotBatch::query()->where('batch_id', $batch->id)->orderBy('id')->lockForUpdate()->with('lot')->get();
            $lotLinks = LotBatch::query()->where('lot_id', $lot->id)->orderBy('id')->lockForUpdate()->with('batch')->get();
            $batch->setRelation('lotBatches', $batchLinks);
            $lot->setRelation('lotBatches', $lotLinks);
            $locked->setRelation('batch', $batch);
            $locked->setRelation('lot', $lot);

            $batchTotal = $this->sumHundredths($batchLinks);
            $lotTotal = $this->sumHundredths($lotLinks);
            if ($batchLinks->count() < 2
                && $batchTotal <= WeightMath::toHundredths($batch->weight)
                && $lotTotal <= WeightMath::toHundredths($lot->net_weight_kg)) {
                throw ValidationException::withMessages(['relationship' => 'This relationship has no current allocation conflict to reconcile.']);
            }

            $snapshot = $this->originalValues($locked);
            $approved = null;

            if ($decision === 'correction_approved') {
                if ($proposedAllocationKg === null) {
                    throw ValidationException::withMessages(['proposed_allocation_kg' => 'Enter the proposed allocation for the approved correction.']);
                }

                $proposedHundredths = WeightMath::toHundredths($proposedAllocationKg);
                $batchWeight = WeightMath::toHundredths($locked->batch?->weight);
                $batchAllocated = $this->sumHundredths($locked->batch?->lotBatches ?? []);
                $lotWeight = WeightMath::toHundredths($locked->lot?->net_weight_kg);
                $lotAllocated = $this->sumHundredths($locked->lot?->lotBatches ?? []);
                $batchWithoutCurrent = $batchAllocated - WeightMath::toHundredths($locked->allocation_kg);
                $withoutCurrent = $lotAllocated - WeightMath::toHundredths($locked->allocation_kg);

                if ($proposedHundredths <= 0 || $batchWithoutCurrent + $proposedHundredths > $batchWeight || $withoutCurrent + $proposedHundredths > $lotWeight) {
                    throw ValidationException::withMessages(['proposed_allocation_kg' => 'The proposed allocation must be positive and fit within both the batch and lot weights.']);
                }

                $approved = ['allocation_kg' => WeightMath::fromHundredths($proposedHundredths)];
            }

            return LotBatchReconciliationReview::query()->create([
                'lot_batch_id' => $locked->id,
                'admin_user_id' => $adminId,
                'decision' => $decision,
                'original_values' => $snapshot,
                'approved_values' => $approved,
                'reason' => $reason,
                'action_performed' => 'review_recorded_only',
            ]);
        });
    }

    private function conflicts(): Builder
    {
        return LotBatch::query()
            ->where(function (Builder $query): void {
                $query
                    ->whereRaw('(SELECT COUNT(*) FROM lot_batch lb2 WHERE lb2.batch_id = lot_batch.batch_id) > 1')
                    ->orWhereRaw('COALESCE((SELECT SUM(lb3.allocation_kg) FROM lot_batch lb3 WHERE lb3.batch_id = lot_batch.batch_id), 0) > COALESCE((SELECT b2.weight FROM batches b2 WHERE b2.id = lot_batch.batch_id), 0)')
                    ->orWhereRaw('COALESCE((SELECT SUM(lb4.allocation_kg) FROM lot_batch lb4 WHERE lb4.lot_id = lot_batch.lot_id), 0) > COALESCE((SELECT l2.net_weight_kg FROM lots l2 WHERE l2.id = lot_batch.lot_id), 0)');
            });
    }

    private function present(LotBatch $link): array
    {
        $batchTotal = $this->sumHundredths($link->batch?->lotBatches ?? []);
        $batchWeight = WeightMath::toHundredths($link->batch?->weight);
        $lotTotal = $this->sumHundredths($link->lot?->lotBatches ?? []);
        $lotWeight = WeightMath::toHundredths($link->lot?->net_weight_kg);

        return [
            'id' => $link->id,
            'batch_id' => $link->batch_id,
            'batch_number' => $link->batch_number ?: $link->batch?->batch_number,
            'batch_weight_kg' => WeightMath::fromHundredths($batchWeight),
            'batch_total_allocation_kg' => WeightMath::fromHundredths($batchTotal),
            'batch_remaining_kg' => WeightMath::fromHundredths($batchWeight - $batchTotal),
            'batch_excess_kg' => WeightMath::fromHundredths(max(0, $batchTotal - $batchWeight)),
            'lot_id' => $link->lot_id,
            'lot_number' => $link->lot?->lot_number,
            'lot_weight_kg' => WeightMath::fromHundredths($lotWeight),
            'lot_total_allocation_kg' => WeightMath::fromHundredths($lotTotal),
            'lot_excess_kg' => WeightMath::fromHundredths(max(0, $lotTotal - $lotWeight)),
            'duplicate_batch' => $link->batch?->lotBatches->count() > 1,
            'batch_overallocated' => $batchTotal > $batchWeight,
            'lot_overallocated' => $lotTotal > $lotWeight,
            'allocation_kg' => $link->allocation_kg,
            'previous_batch_status' => $link->previous_batch_status,
            'relationship_created_at' => $link->created_at?->toDateTimeString(),
            'batch_links' => $link->batch?->lotBatches->map(fn (LotBatch $item): array => [
                'id' => $item->id, 'lot_id' => $item->lot_id, 'lot_number' => $item->lot?->lot_number,
                'allocation_kg' => $item->allocation_kg, 'previous_batch_status' => $item->previous_batch_status,
                'created_at' => $item->created_at?->toDateTimeString(),
            ])->values() ?? [],
            'lot_links' => $link->lot?->lotBatches->map(fn (LotBatch $item): array => [
                'id' => $item->id, 'batch_id' => $item->batch_id, 'batch_number' => $item->batch_number ?: $item->batch?->batch_number,
                'allocation_kg' => $item->allocation_kg,
            ])->values() ?? [],
            'reviews' => $link->reconciliationReviews->map(fn (LotBatchReconciliationReview $review): array => [
                'id' => $review->id, 'decision' => $review->decision, 'reason' => $review->reason,
                'admin' => $review->administrator?->name, 'created_at' => $review->created_at?->toDateTimeString(),
                'original_values' => $review->original_values, 'approved_values' => $review->approved_values,
                'action_performed' => $review->action_performed,
            ])->values(),
        ];
    }

    private function originalValues(LotBatch $link): array
    {
        return [
            'relationship_id' => $link->id,
            'lot_id' => $link->lot_id,
            'batch_id' => $link->batch_id,
            'batch_number' => $link->batch_number ?: $link->batch?->batch_number,
            'allocation_kg' => $link->allocation_kg,
            'previous_batch_status' => $link->previous_batch_status,
            'relationship_created_at' => $link->created_at?->toDateTimeString(),
            'batch_weight_kg' => $link->batch?->weight,
            'batch_total_allocated_kg' => WeightMath::fromHundredths($this->sumHundredths($link->batch?->lotBatches ?? [])),
            'lot_number' => $link->lot?->lot_number,
            'lot_weight_kg' => $link->lot?->net_weight_kg,
            'lot_total_allocated_kg' => WeightMath::fromHundredths($this->sumHundredths($link->lot?->lotBatches ?? [])),
        ];
    }

    /** @param iterable<LotBatch> $links */
    private function sumHundredths(iterable $links): int
    {
        $total = 0;
        foreach ($links as $link) {
            $total += WeightMath::toHundredths($link->allocation_kg);
        }

        return $total;
    }
}
