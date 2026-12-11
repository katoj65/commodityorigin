<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotRequestQuote extends Model
{
    use HasFactory;

    protected $fillable = [
        'lot_request_id', 'business_profile_id', 'seller_user_id', 'created_by_user_id', 'market_id',
        'quantity', 'unit', 'unit_price', 'currency', 'origin', 'available_from',
        'delivery_terms', 'valid_until', 'notes', 'status', 'submitted_by_user_id', 'current_version',
        'total_value', 'quality_specifications', 'processing_method', 'destination', 'incoterm',
        'expected_delivery_date', 'payment_terms', 'packaging', 'quality_conditions',
        'inspection_conditions', 'additional_conditions',
        'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:4',
            'total_value' => 'decimal:4',
            'current_version' => 'integer',
            'available_from' => 'date',
            'expected_delivery_date' => 'date',
            'valid_until' => 'date',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function lotRequest(): BelongsTo
    {
        return $this->belongsTo(LotRequest::class);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LotRequestQuoteVersion::class)->orderByDesc('version');
    }

    public function activity(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LotRequestActivity::class);
    }
}
