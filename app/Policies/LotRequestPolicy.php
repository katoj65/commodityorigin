<?php

namespace App\Policies;

use App\Models\BusinessProfile;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\User;
use App\Services\BusinessAccessService;

class LotRequestPolicy
{
    public function __construct(private readonly BusinessAccessService $businessAccess)
    {
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, LotRequest $lotRequest): bool
    {
        if ($user->isAdmin() || $this->requestCreatorId($lotRequest) === (int) $user->id) {
            return true;
        }

        if (! $user->isAdmin() && $lotRequest->businessProfile
            && $this->businessAccess->canManage($user, $lotRequest->businessProfile)) {
            return true;
        }

        $businessIds = $this->businessAccess->profilesFor($user)->modelKeys();
        if (in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)) {
            return true;
        }

        return $businessIds !== []
            && ($lotRequest->participations()->whereIn('business_profile_id', $businessIds)->exists()
                || $lotRequest->quotes()->whereIn('business_profile_id', $businessIds)->exists());
    }

    public function close(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin()
            || ($this->requestCreatorId($lotRequest) === (int) $user->id
                && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true));
    }

    public function createQuote(User $user, LotRequest $lotRequest, BusinessProfile $business): bool
    {
        return ! $user->isAdmin()
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && (int) $lotRequest->business_profile_id !== (int) $business->id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)
            && $business->exists
            && $this->businessAccess->canManage($user, $business)
            && $lotRequest->participations()->where('business_profile_id', $business->id)->where('status', 'interested')->exists();
    }

    public function participate(User $user, LotRequest $lotRequest, BusinessProfile $business): bool
    {
        return ! $user->isAdmin()
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && (int) $lotRequest->business_profile_id !== (int) $business->id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)
            && $this->businessAccess->canManage($user, $business);
    }

    public function updateQuote(User $user, LotRequest $lotRequest, LotRequestQuote $quote): bool
    {
        return ! $user->isAdmin()
            && (int) $quote->lot_request_id === (int) $lotRequest->id
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && (int) $quote->business_profile_id !== (int) $lotRequest->business_profile_id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)
            && $quote->status === 'changes_requested'
            && $this->businessAccess->canManage($user, $quote->businessProfile);
    }

    public function reviewQuote(User $user, LotRequest $lotRequest): bool
    {
        return $this->requestCreatorId($lotRequest) === (int) $user->id;
    }

    public function update(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, LotRequest $lotRequest): bool
    {
        return $user->isAdmin();
    }

    private function requestCreatorId(LotRequest $lotRequest): ?int
    {
        $id = $lotRequest->user_id ?? $lotRequest->created_by_user_id;

        return $id === null ? null : (int) $id;
    }
}
