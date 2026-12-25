<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\Lot;
use App\Models\User;

class LotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->canSellCoffee();
    }

    /**
     * Determine whether the user can create a lot.
     *
     * When authorizing against a specific batch (the batch-scoped creation
     * flow), the batch must be owned by the user. Standalone lot creation
     * still requires a selling trading role; batches can be linked afterward.
     */
    public function create(User $user, ?Batch $batch = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->canSellCoffee()) {
            return false;
        }

        if ($batch) {
            return (int) $batch->user_id === (int) $user->id
                || ($batch->inventory_id !== null && (int) $batch->inventory_id === (int) $user->inventory?->id);
        }

        return true;
    }

    /**
     * Determine whether the user can view the lot.
     */
    public function view(User $user, Lot $lot): bool
    {
        return $this->ownsOrAdmins($user, $lot);
    }

    /**
     * Determine whether the user can update the lot.
     */
    public function update(User $user, Lot $lot): bool
    {
        return $this->ownsOrAdmins($user, $lot);
    }

    /**
     * Determine whether the user can delete the lot.
     */
    public function delete(User $user, Lot $lot): bool
    {
        return $this->ownsOrAdmins($user, $lot);
    }

    /**
     * Determine whether the user can publish the lot to the live market.
     */
    public function publish(User $user, Lot $lot): bool
    {
        return $this->ownsOrAdmins($user, $lot);
    }

    /**
     * Determine whether the user owns the lot or can manage it as an admin.
     */
    private function ownsOrAdmins(User $user, Lot $lot): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->canSellCoffee()) {
            return false;
        }

        return (int) $lot->user_id === (int) $user->id
            || ($lot->inventory_id !== null && (int) $lot->inventory_id === (int) $user->inventory?->id);
    }
}
