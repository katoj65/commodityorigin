<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseTransactionDocument extends Model
{
    protected $fillable = [
        'lot_request_id', 'purchase_agreement_id', 'business_profile_id', 'uploaded_by_user_id',
        'title', 'category', 'description', 'storage_path', 'original_name', 'mime_type', 'file_size',
    ];

    public function lotRequest(): BelongsTo { return $this->belongsTo(LotRequest::class); }
    public function agreement(): BelongsTo { return $this->belongsTo(PurchaseAgreement::class, 'purchase_agreement_id'); }
    public function businessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by_user_id'); }
}
