<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chat extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'agent_id',
        'negotiation_conversation_id',
        'proposal_quote_id',
        'offer_proposal_id',
        'role',
        'status',
        'message',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function negotiationConversation(): BelongsTo
    {
        return $this->belongsTo(NegotiationConversation::class, 'negotiation_conversation_id');
    }

    public function proposalQuote(): BelongsTo
    {
        return $this->belongsTo(LotRequestQuote::class, 'proposal_quote_id');
    }

    public function offerProposal(): BelongsTo
    {
        return $this->belongsTo(OfferProposal::class);
    }
}
