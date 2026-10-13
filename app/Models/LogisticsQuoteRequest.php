<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsQuoteRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'reference',
        'user_id',
        'lot_id',
        'origin_region_id',
        'origin_detail',
        'export_port_id',
        'destination_port_id',
        'cargo_description',
        'net_weight_kg',
        'packaging_format',
        'transport_mode',
        'target_ship_date',
        'status',
        'notes',
        'quoted_amount',
        'quoted_currency',
        'quoted_at',
        'quoted_by_user_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'net_weight_kg' => 'integer',
        'target_ship_date' => 'date',
        'quoted_amount' => 'decimal:2',
        'quoted_at' => 'datetime',
    ];

    /**
     * The user who requested this quote.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The specific coffee lot this request is for, if any.
     */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /**
     * The Uganda coffee-growing region this cargo originates from, if any.
     */
    public function originRegion(): BelongsTo
    {
        return $this->belongsTo(CoffeeGrowingRegion::class, 'origin_region_id');
    }

    /**
     * The export gateway port.
     */
    public function exportPort(): BelongsTo
    {
        return $this->belongsTo(ShippingPort::class, 'export_port_id');
    }

    /**
     * The destination port.
     */
    public function destinationPort(): BelongsTo
    {
        return $this->belongsTo(ShippingPort::class, 'destination_port_id');
    }

    /**
     * The staff/admin user who provided the quote, if any.
     */
    public function quotedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quoted_by_user_id');
    }
}
