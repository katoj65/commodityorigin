<?php

namespace App\Policies;

use App\Models\PurchaseDueDiligenceReview;
use App\Models\User;

class PurchaseDueDiligencePolicy
{
    public function viewAny(User $user): bool { return $user->isAdmin(); }
    public function view(User $user, PurchaseDueDiligenceReview $review): bool { return $user->isAdmin(); }
    public function manage(User $user, PurchaseDueDiligenceReview $review): bool { return $user->isAdmin(); }
}
