<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseTransactionAcknowledgement extends Model
{
    protected $fillable = [
        'lot_request_id', 'purchase_agreement_id', 'transaction_reference', 'administrator_user_id',
        'due_diligence_outcome', 'review_notes', 'acknowledged_at',
    ];

    protected function casts(): array { return ['acknowledged_at' => 'datetime']; }

    public function lotRequest(): BelongsTo { return $this->belongsTo(LotRequest::class); }
    public function agreement(): BelongsTo { return $this->belongsTo(PurchaseAgreement::class, 'purchase_agreement_id'); }
    public function administrator(): BelongsTo { return $this->belongsTo(User::class, 'administrator_user_id'); }
}
