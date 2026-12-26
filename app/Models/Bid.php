<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bid extends Model
{
    protected $fillable = ['auction_id', 'lot_id', 'user_id', 'bid_reference', 'bid_amount', 'quantity', 'currency', 'unit', 'idempotency_key', 'validation_result', 'notes', 'status'];

    protected $casts = [
        'bid_amount' => 'decimal:2',
        'quantity'   => 'decimal:2',
        'validation_result' => 'array',
    ];

    public function lot()
    {
        return $this->belongsTo(Lot::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function auction()
    {
        return $this->belongsTo(Auction::class);
    }
}
