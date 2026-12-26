<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LotRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'created_by_user_id',
        'business_profile_id',
        'market_id',
        'request_number',
        'submission_token',
        'crop_type',
        'variety',
        'grade',
        'origin',
        'incoterm',
        'port',
        'screen_size',
        'quality_specifications',
        'processing_method',
        'destination',
        'preferred_delivery_date',
        'amount',
        'target_price',
        'currency',
        'quantity',
        'unit',
        'notes',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'quantity'   => 'decimal:2',
            'target_price' => 'decimal:4',
            'preferred_delivery_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(LotRequestQuote::class)->latest();
    }

    public function notificationDeliveries(): HasMany
    {
        return $this->hasMany(BuyerRequestNotificationDelivery::class);
    }

    public function participations(): HasMany
    {
        return $this->hasMany(LotRequestParticipation::class);
    }

    public function activity(): HasMany
    {
        return $this->hasMany(LotRequestActivity::class)->latest();
    }

    public function purchaseAgreements(): HasMany
    {
        return $this->hasMany(PurchaseAgreement::class)->orderByDesc('version');
    }

    public function currentPurchaseAgreement(): HasOne
    {
        return $this->hasOne(PurchaseAgreement::class)->latestOfMany('version');
    }

    public function latestQuote(): HasOne
    {
        return $this->hasOne(LotRequestQuote::class)->latestOfMany('id');
    }

    public function latestActivity(): HasOne
    {
        return $this->hasOne(LotRequestActivity::class)->latestOfMany('id');
    }

    public function transactionAcknowledgement(): HasOne
    {
        return $this->hasOne(PurchaseTransactionAcknowledgement::class);
    }
}
