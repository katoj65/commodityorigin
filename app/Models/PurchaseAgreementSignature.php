<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseAgreementSignature extends Model
{
    protected $fillable = [
        'purchase_agreement_id', 'business_profile_id', 'signer_user_id', 'party_role', 'signer_name',
        'signer_title', 'signature_method', 'signature_representation', 'consent_to_sign',
        'agreement_hash', 'audit_metadata', 'signed_at',
    ];

    protected function casts(): array { return ['consent_to_sign' => 'boolean', 'audit_metadata' => 'array', 'signed_at' => 'datetime']; }

    public function agreement(): BelongsTo { return $this->belongsTo(PurchaseAgreement::class, 'purchase_agreement_id'); }
    public function businessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class); }
    public function signer(): BelongsTo { return $this->belongsTo(User::class, 'signer_user_id'); }
}
