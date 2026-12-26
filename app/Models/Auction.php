<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auction extends Model
{
    use HasFactory;

    protected $fillable = [
        'lot_id',
        'market_id',
        'user_id',
        'owner_user_id',
        'seller_user_id',
        'winner_user_id',
        'created_by_user_id',
        'verified_by_user_id',
        'auction_reference',
        'lot_code',
        'name',
        'origin',
        'type',
        'process',
        'quality_score',
        'quantity',
        'price_per_kg',
        'demand',
        'badges',
        'target_market',
        'status',
        'verification_status',
        'reserve_price',
        'awarded_price',
        'awarded_quantity',
        'bid_increment',
        'currency',
        'unit',
        'opens_at',
        'closes_at',
        'timezone',
        'eligibility_type',
        'bid_visibility',
        'reserve_visible',
        'extension_threshold_minutes',
        'extension_minutes',
        'max_extensions',
        'extension_count',
        'selling_basis',
        'delivery_location',
        'delivery_timeframe',
        'logistics_conditions',
        'inspection_requirements',
        'payment_terms',
        'verified_at',
        'published_at',
        'closed_at',
        'awarded_at',
        'reservation_released_at',
        'reservation_committed_at',
        'cancelled_at',
        'outcome_reason',
        'notes',
        'image',
    ];

    protected $casts = [
        'quality_score' => 'decimal:2',
        'quantity' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'reserve_price' => 'decimal:4',
        'awarded_price' => 'decimal:4',
        'awarded_quantity' => 'decimal:2',
        'bid_increment' => 'decimal:4',
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
        'verified_at' => 'datetime',
        'published_at' => 'datetime',
        'closed_at' => 'datetime',
        'awarded_at' => 'datetime',
        'reservation_released_at' => 'datetime',
        'reservation_committed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'reserve_visible' => 'boolean',
        'badges' => 'array',
    ];

    public const MANAGED_STATUSES = [
        'draft', 'pending_verification', 'scheduled', 'live', 'closing', 'closed',
        'pending_award', 'awarded', 'unsuccessful', 'cancelled', 'completed',
    ];

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function bids(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Bid::class);
    }

    public function authorization(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AuctionAuthorization::class);
    }

    public function participants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AuctionParticipant::class);
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AuctionEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function order(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
