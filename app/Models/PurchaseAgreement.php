<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseAgreement extends Model
{
    protected $fillable = [
        'lot_request_id', 'lot_request_quote_id', 'lot_request_quote_version_id', 'previous_agreement_id',
        'agreement_reference', 'version', 'status', 'agreement_data', 'agreement_document_path',
        'agreement_hash', 'signed_document_path', 'signed_document_hash', 'generated_by_user_id',
        'generated_at', 'first_signed_at', 'fully_signed_at', 'superseded_at',
    ];

    protected function casts(): array
    {
        return [
            'agreement_data' => 'array', 'version' => 'integer', 'generated_at' => 'datetime',
            'first_signed_at' => 'datetime', 'fully_signed_at' => 'datetime', 'superseded_at' => 'datetime',
        ];
    }

    public function lotRequest(): BelongsTo { return $this->belongsTo(LotRequest::class); }
    public function quote(): BelongsTo { return $this->belongsTo(LotRequestQuote::class, 'lot_request_quote_id'); }
    public function quoteVersion(): BelongsTo { return $this->belongsTo(LotRequestQuoteVersion::class, 'lot_request_quote_version_id'); }
    public function previousAgreement(): BelongsTo { return $this->belongsTo(self::class, 'previous_agreement_id'); }
    public function generatedBy(): BelongsTo { return $this->belongsTo(User::class, 'generated_by_user_id'); }
    public function signatures(): HasMany { return $this->hasMany(PurchaseAgreementSignature::class); }
    public function dueDiligenceReview(): HasOne { return $this->hasOne(PurchaseDueDiligenceReview::class); }
    public function documents(): HasMany { return $this->hasMany(PurchaseTransactionDocument::class); }
    public function acknowledgement(): HasOne { return $this->hasOne(PurchaseTransactionAcknowledgement::class); }
}
