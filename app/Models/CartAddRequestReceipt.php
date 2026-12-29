<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartAddRequestReceipt extends Model
{
    protected $fillable = [
        'request_token',
        'user_id',
        'cartable_type',
        'cartable_id',
        'cart_item_id',
        'quantity',
        'payload_hash',
        'response_payload',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'response_payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cartItem(): BelongsTo
    {
        return $this->belongsTo(CartItem::class);
    }
}
