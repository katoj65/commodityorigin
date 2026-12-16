<?php

namespace App\Policies;

use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\User;

class LotRequestPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function create(User $user): bool { return true; }

    public function view(User $user, LotRequest $lotRequest): bool
    {
        if ($this->requestCreatorId($lotRequest) === (int) $user->id) return true;
        if (in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)) {
            if (! $lotRequest->market_id) return true;
            if ((int) $lotRequest->market?->user_id === (int) $user->id) return true;
        }

        return $lotRequest->quotes()->where(function ($query) use ($user): void {
            $query->where('seller_user_id', $user->id)
                ->orWhere('submitted_by_user_id', $user->id)
                ->orWhere('created_by_user_id', $user->id);
        })->exists() || $lotRequest->participations()->where(function ($query) use ($user): void {
            $query->where('seller_user_id', $user->id)
                ->orWhere('accepted_by_user_id', $user->id);
        })->exists();
    }

    public function close(User $user, LotRequest $lotRequest): bool
    {
        return $this->requestCreatorId($lotRequest) === (int) $user->id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true);
    }

    public function createQuote(User $user, LotRequest $lotRequest): bool
    {
        return $user->hasActiveInventory()
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && (! $lotRequest->market_id || (int) $lotRequest->market?->user_id === (int) $user->id)
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true);
    }

    public function participate(User $user, LotRequest $lotRequest): bool
    {
        return $this->createQuote($user, $lotRequest);
    }

    public function updateQuote(User $user, LotRequest $lotRequest, LotRequestQuote $quote): bool
    {
        return (int) $quote->lot_request_id === (int) $lotRequest->id
            && $this->sellerId($quote) === (int) $user->id
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)
            && $quote->status === 'changes_requested';
    }

    public function withdrawQuote(User $user, LotRequest $lotRequest, LotRequestQuote $quote): bool
    {
        return (int) $quote->lot_request_id === (int) $lotRequest->id
            && $this->sellerId($quote) === (int) $user->id
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true)
            && in_array($quote->status, ['submitted', 'revised', 'changes_requested'], true);
    }

    public function confirmQuoteTerms(User $user, LotRequest $lotRequest, LotRequestQuote $quote): bool
    {
        return (int) $quote->lot_request_id === (int) $lotRequest->id
            && $this->sellerId($quote) === (int) $user->id
            && $this->requestCreatorId($lotRequest) !== (int) $user->id
            && in_array($quote->status, ['approved', 'terms_agreed'], true)
            && $lotRequest->status === 'agreement_preparation';
    }

    public function reviewQuote(User $user, LotRequest $lotRequest): bool
    {
        return $this->requestCreatorId($lotRequest) === (int) $user->id;
    }

    public function update(User $user, LotRequest $lotRequest): bool
    {
        return $this->requestCreatorId($lotRequest) === (int) $user->id;
    }

    public function delete(User $user, LotRequest $lotRequest): bool
    {
        return $this->requestCreatorId($lotRequest) === (int) $user->id;
    }

    private function requestCreatorId(LotRequest $lotRequest): ?int
    {
        $id = $lotRequest->user_id ?? $lotRequest->created_by_user_id;
        return $id === null ? null : (int) $id;
    }

    private function sellerId(LotRequestQuote $quote): ?int
    {
        $id = $quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id;
        return $id === null ? null : (int) $id;
    }
}
