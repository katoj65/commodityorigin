<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;
use App\Services\AgentService;

class FarmPolicy
{
    public function __construct(private readonly AgentService $agents)
    {
    }

    /**
     * Determine whether the user can view the farm directory.
     */
    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    /**
     * Determine whether the user can view a single farm profile. Admins,
     * the farm's creator or legacy linked user, and anyone who has recorded a farm collection
     * against this farm (e.g. via "View Farm Profile" on a Farm Collection
     * they don't otherwise own) can all view it.
     */
    public function view(User $user, Farm $farm): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $farm->created_by_user_id === (int) $user->id
            || (int) $farm->user_id === (int) $user->id) {
            return true;
        }

        return $farm->collections()->where('user_id', $user->id)->exists();
    }

    /** Only administrators may create farms for managed farmer records. */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the farm. Admin or creator only.
     */
    public function update(User $user, Farm $farm): bool
    {
        return $user->isAdmin()
            || (int) $farm->created_by_user_id === (int) $user->id
            || (int) $farm->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can delete the farm. Admin or creator only.
     */
    public function delete(User $user, Farm $farm): bool
    {
        return $user->isAdmin()
            || (int) $farm->created_by_user_id === (int) $user->id
            || (int) $farm->user_id === (int) $user->id;
    }

    /**
     * Admins have full access; everyone else must be subscribed to the
     * Farmer Agent.
     */
    private function allowed(User $user): bool
    {
        return $user->isAdmin() || $this->agents->isSubscribedToAgentType($user->id, 'farmer_agent');
    }
}
