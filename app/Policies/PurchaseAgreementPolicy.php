<?php

namespace App\Policies;

use App\Models\BusinessProfile;
use App\Models\PurchaseAgreement;
use App\Models\User;
use App\Services\BusinessAccessService;

class PurchaseAgreementPolicy
{
    public function __construct(private readonly BusinessAccessService $businessAccess) {}

    public function view(User $user, PurchaseAgreement $agreement): bool
    {
        if ($user->isAdmin() || $this->isRequestCreator($user, $agreement)) return true;
        if (! $user->isAdmin() && $agreement->lotRequest?->businessProfile
            && $this->businessAccess->canManage($user, $agreement->lotRequest->businessProfile)) return true;

        $sellerBusiness = $agreement->quote?->businessProfile;
        return $sellerBusiness !== null
            && ! $user->isAdmin()
            && $this->businessAccess->canManage($user, $sellerBusiness);
    }

    public function sign(User $user, PurchaseAgreement $agreement, string $partyRole, ?BusinessProfile $business = null): bool
    {
        if (! in_array($partyRole, ['buyer', 'seller'], true) || ! $business) return false;

        if ($partyRole === 'buyer') {
            return ($this->isRequestCreator($user, $agreement)
                    || (! $user->isAdmin() && $agreement->lotRequest?->businessProfile
                        && $this->businessAccess->canManage($user, $agreement->lotRequest->businessProfile)))
                && (int) $agreement->lotRequest?->business_profile_id === (int) $business->id
                && $this->businessAccess->canManage($user, $business);
        }

        return ! $user->isAdmin()
            && (int) $agreement->quote?->business_profile_id === (int) $business->id
            && $agreement->lotRequest?->participations()
                ->where('business_profile_id', $business->id)
                ->whereIn('status', ['interested', 'quoted'])
                ->exists()
            && $this->businessAccess->canManage($user, $business);
    }

    public function updateTerms(User $user, PurchaseAgreement $agreement): bool
    {
        return $user->isAdmin() && ! $agreement->signatures()->exists();
    }

    public function requestChanges(User $user, PurchaseAgreement $agreement): bool
    {
        if ($this->isRequestCreator($user, $agreement)) return true;
        if ($user->isAdmin()) return false;

        $sellerBusiness = $agreement->quote?->businessProfile;
        return $sellerBusiness !== null && $this->businessAccess->canManage($user, $sellerBusiness);
    }

    private function isRequestCreator(User $user, PurchaseAgreement $agreement): bool
    {
        $request = $agreement->lotRequest;
        $creatorId = $request?->user_id ?? $request?->created_by_user_id;

        return $creatorId !== null && (int) $creatorId === (int) $user->id;
    }
}
