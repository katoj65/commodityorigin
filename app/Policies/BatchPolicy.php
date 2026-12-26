<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->canSellCoffee();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->canSellCoffee();
    }

    /**
     * Determine whether the user can view the batch profile.
     *
     * Also allowed: the owner of a lot this batch is linked to (via the
     * lot_batch pivot) — a lot's traceability chain links out to its
     * source batch's profile regardless of who recorded the batch.
     */
    public function view(User $user, Batch $batch): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->canSellCoffee()) {
            return false;
        }

        if ($this->ownsBatch($user, $batch)) {
            return true;
        }

        return $batch->lotBatches()
            ->whereHas('lot', fn ($query) => $query->where('user_id', $user->id))
            ->exists();
    }

    /**
     * Determine whether the user can update batch-owned records.
     */
    public function update(User $user, Batch $batch): bool
    {
        return $user->isAdmin() || ($user->canSellCoffee() && $this->ownsBatch($user, $batch));
    }

    /**
     * Determine whether the user can delete the batch.
     */
    public function delete(User $user, Batch $batch): bool
    {
        return $user->isAdmin() || ($user->canSellCoffee() && $this->ownsBatch($user, $batch));
    }

    private function ownsBatch(User $user, Batch $batch): bool
    {
        return (int) $batch->user_id === (int) $user->id
            || ($batch->inventory_id !== null && (int) $batch->inventory_id === (int) $user->inventory?->id);
    }
}
