<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A coffee lot (or part of one) registered as ready for export shipping —
 * the staging record that precedes an actual freight booking. Sibling of
 * LogisticsQuoteRequest (lot_id, origin_region_id, export_port_id,
 * destination_port_id, packaging_format, transport_mode, target_ship_date
 * all follow that same shape), but this records shipping *readiness*
 * against a lot rather than a freight quote transaction.
 */
class ShippingConsignment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'reference',
        'lot_id',
        'user_id',
        'origin_region_id',
        'export_port_id',
        'destination_port_id',
        'quantity_bags',
        'net_weight_kg',
        'packaging_format',
        'transport_mode',
        'target_ship_date',
        'latitude',
        'longitude',
        'status',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity_bags' => 'integer',
        'net_weight_kg' => 'integer',
        'target_ship_date' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /**
     * Bootstrap model event hooks.
     */
    protected static function booted(): void
    {
        // Every new consignment gets a human-readable reference up front
        // (doesn't depend on the id), e.g. "CNG-2026-A1B2C3" — same shape
        // as LogisticsQuoteRequestService::generateReference()'s "LQR-…".
        static::creating(function (ShippingConsignment $consignment): void {
            if (! $consignment->reference) {
                $consignment->reference = self::generateReference();
            }
        });
    }

    protected static function generateReference(): string
    {
        do {
            $candidate = sprintf('CNG-%s-%s', now()->format('Y'), strtoupper(Str::random(6)));
        } while (self::query()->where('reference', $candidate)->exists());

        return $candidate;
    }

    /**
     * The coffee lot this consignment is staging for shipment.
     */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /**
     * The user who registered this lot as ready for shipping.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
}
