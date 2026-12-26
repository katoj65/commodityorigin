<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferProposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'proposal_number',
        'submission_token',
        'offer_id',
        'market_id',
        'negotiation_conversation_id',
        'buyer_user_id',
        'seller_user_id',
        'quantity',
        'unit',
        'proposed_price',
        'currency',
        'destination',
        'preferred_delivery_date',
        'incoterm',
        'notes',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'proposed_price' => 'decimal:4',
            'preferred_delivery_date' => 'date',
            'submitted_at' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(NegotiationConversation::class, 'negotiation_conversation_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }
}
