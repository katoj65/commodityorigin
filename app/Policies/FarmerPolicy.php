<?php

namespace App\Policies;

use App\Models\Farmer;
use App\Models\User;

class FarmerPolicy
{
    /** Only authorized administrators can access managed farmer records. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Farmer $farmer): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Only administrators can update managed farmer records. */
    public function update(User $user, Farmer $farmer): bool
    {
        return $user->isAdmin();
    }

    /** Only administrators can delete managed farmer records. */
    public function delete(User $user, Farmer $farmer): bool
    {
        return $user->isAdmin();
    }
}
