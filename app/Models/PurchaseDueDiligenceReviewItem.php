<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseDueDiligenceReviewItem extends Model
{
    protected $fillable = [
        'purchase_due_diligence_review_id', 'checklist_item_id', 'checklist_name', 'status',
        'notes', 'reviewed_by_user_id', 'reviewed_at',
    ];

    protected function casts(): array { return ['reviewed_at' => 'datetime']; }

    public function review(): BelongsTo { return $this->belongsTo(PurchaseDueDiligenceReview::class, 'purchase_due_diligence_review_id'); }
    public function checklistItem(): BelongsTo { return $this->belongsTo(PurchaseDueDiligenceChecklistItem::class, 'checklist_item_id'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by_user_id'); }
}
