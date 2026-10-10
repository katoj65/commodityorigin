<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortCongestionStatus extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'port_congestion_status';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipping_port_id',
        'congestion_level',
        'priority',
        'average_wait_days',
        'vessels_waiting',
        'notes',
        'reported_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'priority' => 'integer',
        'average_wait_days' => 'decimal:1',
        'vessels_waiting' => 'integer',
        'reported_at' => 'datetime',
    ];

    /**
     * Get the shipping port this congestion status belongs to.
     */
    public function shippingPort(): BelongsTo
    {
        return $this->belongsTo(ShippingPort::class);
    }
}
