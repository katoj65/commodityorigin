<?php

namespace App\Policies;

use App\Models\SampleRequest;
use App\Models\User;

class SampleRequestPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, SampleRequest $sampleRequest): bool
    {
        return (int) $sampleRequest->requester_user_id === (int) $user->id
            || (int) $sampleRequest->seller_user_id === (int) $user->id;
    }

    public function create(User $user): bool { return true; }

    public function sellerRespond(User $user, SampleRequest $sampleRequest): bool
    {
        return (int) $sampleRequest->seller_user_id === (int) $user->id;
    }

    public function buyerRespond(User $user, SampleRequest $sampleRequest): bool
    {
        return (int) $sampleRequest->requester_user_id === (int) $user->id;
    }
}
