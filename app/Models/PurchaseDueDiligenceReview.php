<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseDueDiligenceReview extends Model
{
    protected $fillable = [
        'purchase_agreement_id', 'assigned_to_user_id', 'reviewed_by_user_id', 'status', 'review_notes',
        'request_message', 'requested_from_role', 'rejection_reason', 'started_at', 'completed_at',
    ];

    protected function casts(): array { return ['started_at' => 'datetime', 'completed_at' => 'datetime']; }

    public function agreement(): BelongsTo { return $this->belongsTo(PurchaseAgreement::class, 'purchase_agreement_id'); }
    public function assignedTo(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to_user_id'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by_user_id'); }
    public function items(): HasMany { return $this->hasMany(PurchaseDueDiligenceReviewItem::class); }
}
