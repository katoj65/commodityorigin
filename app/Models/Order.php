<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_reference',
        'payment_id',
        'buyer_id',
        'seller_id',
        'status',
        'currency',
        'subtotal',
        'delivery_cost',
        'other_charges',
        'total_amount',
        'payment_status',
        'payment_terms',
        'delivery_method',
        'delivery_address',
        'delivery_country',
        'delivery_contact',
        'incoterm',
        'expected_delivery_date',
        'actual_delivery_date',
        'buyer_notes',
        'seller_notes',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_amount' => 'decimal:4',
        'subtotal' => 'decimal:4',
        'delivery_cost' => 'decimal:4',
        'other_charges' => 'decimal:4',
        'expected_delivery_date' => 'date',
        'actual_delivery_date' => 'date',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if ($order->subtotal === null) {
                $order->subtotal = $order->total_amount;
            }
        });
    }

    /** Compatibility alias for older views; the database stores order_reference. */
    public function getOrderNumberAttribute(): ?string
    {
        return $this->order_reference;
    }

    /**
     * The buyer who placed this order.
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function sellerSettlement(): HasOne
    {
        return $this->hasOne(SellerSettlement::class);
    }

    /**
     * The seller who is fulfilling this order.
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function lotRequest(): BelongsTo
    {
        return $this->belongsTo(LotRequest::class);
    }

    public function purchaseAgreement(): BelongsTo
    {
        return $this->belongsTo(PurchaseAgreement::class);
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function shipmentEvents(): HasMany
    {
        return $this->hasMany(OrderShipmentEvent::class)->orderBy('event_at')->orderBy('id');
    }

    /**
     * Every expression of intent submitted on this order.
     */
    public function intents(): HasMany
    {
        return $this->hasMany(OrderIntent::class);
    }

    /**
     * Every inspection requested on this order.
     */
    public function inspections(): HasMany
    {
        return $this->hasMany(OrderInspection::class);
    }

    /**
     * The order's current (most recent) inspection, if any.
     */
    public function inspection(): HasOne
    {
        return $this->hasOne(OrderInspection::class)->latestOfMany();
    }
}
