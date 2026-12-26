<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderShipmentEvent extends Model
{
    protected $fillable = [
        'order_id', 'reported_by_user_id', 'carrier', 'tracking_number', 'tracking_url',
        'status', 'location', 'notes', 'event_at',
    ];

    protected function casts(): array
    {
        return ['event_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }
}
