<?php

namespace App\Policies;

use App\Models\LotRequest;
use App\Models\BusinessProfile;
use App\Models\User;

class LotRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }

    public function close(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin() && in_array($lotRequest->status, ['published', 'pending'], true);
    }

    public function createQuote(User $user, LotRequest $lotRequest, BusinessProfile $business): bool
    {
        return $user->isAdmin()
            && in_array($lotRequest->status, ['published', 'pending'], true)
            && $business->exists;
    }

    public function updateQuote(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin() && in_array($lotRequest->status, ['published', 'pending'], true);
    }

    public function reviewQuote(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }
}
