<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;
class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Farm $farm): bool
    {
        return $user->isAdmin();
    }

    /** Only administrators may create farms for managed farmer records. */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Farm $farm): bool
    {
        return $user->isAdmin() && $farm->archived_at === null;
    }

    public function delete(User $user, Farm $farm): bool
    {
        return $user->isAdmin() && $farm->archived_at === null;
    }

    public function restore(User $user, Farm $farm): bool
    {
        return $user->isAdmin() && $farm->archived_at !== null;
    }
}
