<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'order_id', 'payment_id', 'seller_id', 'amount', 'currency',
        'payment_confirmed_at', 'scheduled_at', 'settled_at', 'status',
        'failure_reason', 'is_demo',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'payment_confirmed_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'settled_at' => 'datetime',
        'is_demo' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
