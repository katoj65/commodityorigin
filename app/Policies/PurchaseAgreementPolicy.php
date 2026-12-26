<?php

namespace App\Policies;

use App\Models\PurchaseAgreement;
use App\Models\User;

class PurchaseAgreementPolicy
{
    public function view(User $user, PurchaseAgreement $agreement): bool
    {
        return $this->partyRole($user, $agreement) !== null;
    }

    public function sign(User $user, PurchaseAgreement $agreement, string $partyRole): bool
    {
        if (! in_array($agreement->status, ['awaiting_buyer_signature', 'awaiting_seller_signature'], true)) {
            return false;
        }

        $requiredRole = $agreement->status === 'awaiting_buyer_signature' ? 'buyer' : 'seller';

        return $partyRole === $requiredRole && $this->partyRole($user, $agreement) === $partyRole
            && ! $agreement->signatures()->where('signer_user_id', $user->id)->exists()
            && ! $agreement->signatures()->where('party_role', $partyRole)->exists();
    }

    public function updateTerms(User $user, PurchaseAgreement $agreement): bool
    {
        return $this->partyRole($user, $agreement) !== null
            && ! $agreement->signatures()->exists()
            && in_array($agreement->status, ['draft', 'awaiting_buyer_signature'], true);
    }

    public function requestChanges(User $user, PurchaseAgreement $agreement): bool
    {
        return $this->partyRole($user, $agreement) !== null
            && in_array($agreement->status, ['awaiting_buyer_signature', 'awaiting_seller_signature'], true);
    }

    public function partyRole(User $user, PurchaseAgreement $agreement): ?string
    {
        $agreement->loadMissing(['lotRequest', 'quote']);
        $buyerId = (int) ($agreement->lotRequest?->user_id ?? $agreement->lotRequest?->created_by_user_id);
        $sellerId = (int) ($agreement->quote?->seller_user_id
            ?? $agreement->quote?->submitted_by_user_id
            ?? $agreement->quote?->created_by_user_id);

        if ($buyerId > 0 && $buyerId === (int) $user->id) return 'buyer';
        if ($sellerId > 0 && $sellerId !== $buyerId && $sellerId === (int) $user->id) return 'seller';

        return null;
    }
}
