<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class BusinessAccessService
{
    /**
     * Business profiles a user owns or is an active, account-linked member of.
     *
     * @return Collection<int, BusinessProfile>
     */
    public function profilesFor(User $user): Collection
    {
        return BusinessProfile::query()
            ->with('user:id,first_name,last_name,email')
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereHas('members', fn ($members) => $members
                        ->where('user_id', $user->id)
                        ->where('status', 'active'));
            })
            ->orderBy('business_name')
            ->get();
    }

    public function canManage(User $user, BusinessProfile $business): bool
    {
        return $user->isAdmin()
            || (int) $business->user_id === (int) $user->id
            || $business->members()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();
    }

    /**
     * Resolve an inventory creator's business only when the association is
     * unambiguous. A member linked to several businesses cannot identify which
     * business owns a market listing because listings currently store user_id.
     */
    public function businessForInventoryUser(User $user): ?BusinessProfile
    {
        $owned = BusinessProfile::query()->where('user_id', $user->id)->first();
        if ($owned) {
            return $owned;
        }

        $memberships = BusinessProfile::query()
            ->whereHas('members', fn ($query) => $query
                ->where('user_id', $user->id)
                ->where('status', 'active'))
            ->get();

        return $memberships->count() === 1 ? $memberships->first() : null;
    }
}
