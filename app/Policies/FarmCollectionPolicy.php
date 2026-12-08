<?php

namespace App\Policies;

use App\Models\FarmCollection;
use App\Models\Farm;
use App\Models\User;

class FarmCollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user, Farm $farm): bool
    {
        return $user->isAdmin() && $farm->archived_at === null;
    }

    public function view(User $user, FarmCollection $collection): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the farm collection.
     */
    public function update(User $user, FarmCollection $collection): bool
    {
        return $user->isAdmin() && $collection->farm?->archived_at === null;
    }

    /**
     * Determine whether the user can delete the farm collection.
     */
    public function delete(User $user, FarmCollection $collection): bool
    {
        return $user->isAdmin() && $collection->farm?->archived_at === null;
    }
}
