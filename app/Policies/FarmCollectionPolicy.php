<?php

namespace App\Policies;

use App\Models\FarmCollection;
use App\Models\Farm;
use App\Models\User;

class FarmCollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->canSellCoffee();
    }

    public function create(User $user, Farm $farm): bool
    {
        // The farm identifies coffee origin. A seller may record coffee they
        // purchased from a farm without being that farm's registered owner.
        return $farm->archived_at === null && ($user->isAdmin() || $user->canSellCoffee());
    }

    public function view(User $user, FarmCollection $collection): bool
    {
        return $user->isAdmin() || (
            $user->canSellCoffee()
            && (int) $collection->user_id === (int) $user->id
        );
    }

    /**
     * Determine whether the user can update the farm collection.
     */
    public function update(User $user, FarmCollection $collection): bool
    {
        if ($user->isAdmin()) {
            return $collection->farm?->archived_at === null;
        }

        return $user->canSellCoffee()
            && (int) $collection->user_id === (int) $user->id
            && $collection->farm?->archived_at === null
            && ! $collection->batchFarmCollections()->exists();
    }

    /**
     * Determine whether the user can delete the farm collection.
     */
    public function delete(User $user, FarmCollection $collection): bool
    {
        if ($user->isAdmin()) {
            return $collection->farm?->archived_at === null;
        }

        return $user->canSellCoffee()
            && (int) $collection->user_id === (int) $user->id
            && $collection->farm?->archived_at === null
            && ! $collection->batchFarmCollections()->exists();
    }
}
