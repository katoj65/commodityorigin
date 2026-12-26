<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Offer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'offer_number',
        'user_id',
        'market_id',
        'crop_type',
        'variety',
        'grade',
        'quantity',
        'unit_price',
        'incoterm',
        'total_amount',
        'currency',
        'notes',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * The user this offer belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The market listing (lot) this offer is negotiating over, if any.
     * The listing's own `user` is the seller side of the deal.
     */
    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function negotiationConversations(): MorphMany
    {
        return $this->morphMany(NegotiationConversation::class, 'context');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(OfferProposal::class);
    }
}
